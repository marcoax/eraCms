<?php

namespace App\eraCms\Domain\Store\PriceRules\Service;

use App\Models\CartItem;
use App\Models\PriceRule;
use Illuminate\Support\Collection;

/**
 * What the Price Rules take off each Cart line, the one place that computes it.
 *
 * A product's quantity is the sum of its lines, variants included. A quantity tier
 * takes its percentage off the customer price of every line; a 3x2 frees
 * floor(quantity / 3) pieces, the cheapest first. Inactive rules are ignored.
 * Each line reduction is rounded to two decimals.
 * Each reduced line also keeps the rule that reduced it, for its label.
 */
final readonly class PriceRuleReductions
{
    /**
     * @param  array<int, float>  $byCartItem  line reduction keyed by cart item id
     * @param  array<int, PriceRule>  $rulesByCartItem  the rule that reduced the line, keyed by cart item id
     */
    private function __construct(private array $byCartItem, private array $rulesByCartItem) {}

    /**
     * @param  Collection<int, CartItem>  $cartItems  with their product and its price rules loaded
     */
    public static function of(Collection $cartItems): self
    {
        $byCartItem = [];
        $rulesByCartItem = [];
        foreach ($cartItems->groupBy('product_id') as $lines) {
            [$reductions, $rule] = self::productReductions($lines);
            $byCartItem += $reductions;
            foreach (array_keys(array_filter($reductions)) as $cartItemId) {
                $rulesByCartItem[$cartItemId] = $rule;
            }
        }

        return new self($byCartItem, $rulesByCartItem);
    }

    public function forCartItem(CartItem $cartItem): float
    {
        return $this->byCartItem[$cartItem->id] ?? 0.0;
    }

    public function ruleForCartItem(CartItem $cartItem): ?PriceRule
    {
        return $this->rulesByCartItem[$cartItem->id] ?? null;
    }

    public function lineTotalFor(CartItem $cartItem): float
    {
        return round($cartItem->fullTotal() - $this->forCartItem($cartItem), 2);
    }

    /**
     * @param  Collection<int, CartItem>  $lines  the Cart lines of one product
     * @return array{array<int, float>, PriceRule|null} the line reductions and the rule behind them
     */
    private static function productReductions(Collection $lines): array
    {
        $rules = $lines->first()->product?->price_rules->where('is_active', true) ?? collect();
        $quantity = (int) $lines->sum('quantity');

        $threeForTwo = $rules->firstWhere('type', PriceRule::THREE_FOR_TWO);
        if ($threeForTwo) {
            return [self::threeForTwo($lines, intdiv($quantity, 3)), $threeForTwo];
        }

        $tier = $rules->where('type', PriceRule::QUANTITY_TIER)->first(
            fn (PriceRule $rule): bool => $quantity >= $rule->from_quantity && ($rule->to_quantity === null || $quantity <= $rule->to_quantity)
        );
        if (! $tier) {
            return [[], null];
        }

        return [$lines->mapWithKeys(fn (CartItem $line): array => [
            $line->id => round($line->price * $line->quantity * $tier->amount / 100, 2),
        ])->all(), $tier];
    }

    /**
     * @param  Collection<int, CartItem>  $lines
     * @return array<int, float>
     */
    private static function threeForTwo(Collection $lines, int $freePieces): array
    {
        $reductions = [];
        foreach ($lines->sortBy([['price', 'asc'], ['id', 'asc']]) as $line) {
            $free = min($freePieces, (int) $line->quantity);
            $freePieces -= $free;
            $reductions[$line->id] = round($line->price * $free, 2);
        }

        return $reductions;
    }
}
