<?php

namespace App\eraCms\Domain\Store;

use App\eraCms\Domain\Store\Cart\CartStatus;
use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Payment\PayPal\PayPalHelper;
use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleReductions;
use App\eraCms\Resources\CartItemResource;
use App\eraCms\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreHelper
{
    public static function isShippingEnabled(): bool
    {
        return config('eraCms.store.shipping.enabled');
    }

    public static function getOrderByToken(string $token): Order|false
    {
        $order = Order::where('token', $token)->with(['payment', 'billing_address', 'shipping_address'])->first();

        return $order ?? false;
    }

    public static function formatPrice($price): string
    {
        $formatted_price = number_format(floatval($price), config('eraCms.store.formatting.decimals'), config('eraCms.store.formatting.decimal_separator'), config('eraCms.store.formatting.thousands_separator'));

        if (config('eraCms.store.formatting.prepend_currency')) {
            $formatted_price = config('eraCms.store.currency_symbol').' '.$formatted_price;
        }
        if (config('eraCms.store.formatting.append_currency')) {
            $formatted_price .= ' '.config('eraCms.store.currency_symbol');
        }

        return $formatted_price;
    }

    /**
     * Format the quantity total at the current customer price in store currency; Price Rule reductions are not applied.
     */
    public static function formatProductPrice(Product|ProductVariant|CartItem $product, int $quantity = 1): string
    {
        $price = $product instanceof CartItem ? $product->price : $product->customer_price;

        return self::formatPrice($price * $quantity);
    }

    /** @return Collection<int, CartItem> */
    public static function loadCartItems(Cart $cart): Collection
    {
        $cart->loadMissing(['cart_items' => fn ($query) => $query->list()->withProductGraph()]);

        foreach ($cart->cart_items as $item) {
            if ($item->variant && $item->variant->product_id == $item->product_id) {
                $item->variant->setRelation('product', $item->product);
            }
        }

        return $cart->cart_items;
    }

    /**
     * The Cart's products: the sum of its line totals, each rounded at the customer price less its
     * Price Rule reduction, so it matches the sum of the order lines' total_price.
     */
    public static function getCartTotal(?Cart $cart = null): float|int
    {
        if (! $cart) {
            $cart = self::getSessionCart();
        }
        if ($cart) {
            $cart_items = self::loadCartItems($cart);
            $reductions = PriceRuleReductions::of($cart_items);

            return round($cart_items->sum(fn (CartItem $item): float => $reductions->lineTotalFor($item)), 2);
        }

        return 0;
    }

    public static function getCartItemCount(?Cart $cart = null): int
    {
        if (! $cart) {
            $cart = self::getSessionCart();
        }

        if ($cart) {
            return (StoreFeatures::displayCartQuantity())
                ? $cart->cart_items()->sum('quantity')
                : $cart->cart_items()->count();
        }

        return 0;
    }

    public static function getSessionCart(): Cart|false
    {
        if (session()->has('cart')) {
            $id = session('cart');
            $cart = Cart::query()->withStatus(CartStatus::New)->where('id', $id)->withCount('cart_items')->first();

            return ($cart)
                ?: false;
        }

        return false;
    }

    public static function setSessionCart(Cart $cart): void
    {
        session()->put('cart', $cart->id);
    }

    public static function forgetSessionCart(): void
    {
        session()->forget('cart');
    }

    public static function getUserCart(): Cart|false
    {
        if ($user = Auth::user()) {
            $cart = Cart::query()->withStatus(CartStatus::New)->where('user_id', $user->id)->orderBy('created_at', 'desc')->first();
        }

        return $cart ?? false;
    }

    public static function cartCreate(): Cart
    {
        $cart = new Cart(['user_id' => Auth::id()]);
        $cart->save();

        $token = Str::random(56).'$'.$cart->id;
        $cart->update(['token' => $token]);
        self::setSessionCart($cart);

        return $cart;
    }

    /**
     * Add validated product quantity to the session cart, creating it if absent; return cart, items, and count.
     * The line's resulting quantity (existing plus added) is corrected to its order limits.
     * A product with variants requires one of its variants, as the storefront does: no base-product line.
     * The selected variant must be active, available for order, and in stock.
     * Concurrent adds of the same product and variant stay on one Cart line (no duplicate line) via the
     * `cart_items_line_unique` index and firstOrCreate's createOrFirst fallback; do not call inside an outer
     * DB transaction on MySQL, where REPEATABLE READ hides the competing row and the unique violation is rethrown.
     */
    public static function cartItemAdd($request): array
    {
        $product = Product::findOrFail($request['product_id']);
        $variant = null;
        Validator::make($request, [
            'quantity' => ['sometimes', 'required', 'integer', 'min:1'],
            'product_variant_id' => [
                'bail',
                Rule::requiredIf(static fn (): bool => $product->hasVariants()),
                'nullable',
                'integer',
                static function (string $_attribute, mixed $value, Closure $fail) use ($product, &$variant): void {
                    $variant = ProductVariant::query()->without(['combinations', 'product'])
                        ->useWritePdo()->whereBelongsTo($product)->whereKey($value)->first();

                    if ($variant === null) {
                        $fail('validation.exists')->translate();
                    } elseif (! $variant->isOrderable()) {
                        $fail(__('store.alerts.add_fail'));
                    }
                },
            ],
            'product_id' => [
                static function (string $_attribute, mixed $_value, Closure $fail) use ($product): void {
                    if (! $product->isPurchasable()) {
                        $fail(__('store.alerts.add_fail'));
                    }
                },
            ],
        ])->validate();

        // Optional rules skip blank strings, which direct callers can pass without HTTP normalization.
        if ($variant === null && data_get($request, 'product_variant_id') !== null) {
            throw ValidationException::withMessages(['product_variant_id' => __('store.alerts.add_fail')]);
        }

        $cart = (self::getSessionCart()) ?: self::cartCreate();
        $quantity = data_get($request, 'quantity', 1);
        $cart_item = CartItem::firstOrCreate([
            'cart_id' => $cart->id,
            'product_id' => $request['product_id'],
            'product_variant_id' => $variant?->id,
        ]);

        $cart_item->setRelation('product', $product);
        $cart_item->setRelation('variant', $variant);
        self::changeItemQuantity($cart_item, (int) $quantity);

        return [
            'cart' => $cart,
            'cart_items' => self::getCartItems($cart),
            'cart_count' => self::getCartItemCount($cart),
        ];
    }

    /**
     * Add `$change` (negative to remove) to the line's stored quantity and save the result corrected to its
     * order limits, or delete the line when the result is <= 0 or a decrement starts at the line's minimum (below
     * it no quantity is valid, so a stepper would otherwise be stuck there); return the saved quantity, 0 when deleted.
     * The stored value is read under a row lock, so concurrent changes cannot push the line past its maximum,
     * and the sum saturates at PHP_INT_MAX instead of overflowing to float. The model's quantity is synced to the
     * stored value first, so save() compares the result with the database rather than with a stale model.
     * A line deleted since it was loaded stays deleted: nothing is saved or re-created, and 0 is returned.
     */
    public static function changeItemQuantity(CartItem $cart_item, int $change): int
    {
        return DB::transaction(static function () use ($cart_item, $change): int {
            $stored = CartItem::query()->whereKey($cart_item->getKey())->lockForUpdate()->toBase()->value('quantity');
            if ($stored === null) {
                return 0;
            }
            $stored = (int) $stored;
            $quantity = $change > PHP_INT_MAX - $stored ? PHP_INT_MAX : $stored + $change;
            $cart_item->quantity = $stored;
            $cart_item->syncOriginalAttribute('quantity');

            if ($quantity <= 0 || ($change < 0 && $stored <= $cart_item->quantityLimits()['min'])) {
                $cart_item->delete();

                return 0;
            }

            $cart_item->quantity = $cart_item->limitQuantity($quantity);
            $cart_item->save();

            return $cart_item->quantity;
        });
    }

    public static function getCartItems(?Cart $cart = null): SupportCollection
    {
        $cart ??= self::getSessionCart();

        if (! $cart) {
            return collect([]);
        }
        $cartItems = self::loadCartItems($cart);
        $reductions = PriceRuleReductions::of($cartItems);

        return $cartItems->map(fn ($item) => new CartItemResource($item, $reductions));
    }

    /**
     * Delete only an item owned by the session cart; return its cart and count, or false when absent.
     */
    public static function cartItemRemove($cart_item_id)
    {
        $cart = self::getSessionCart();
        if ($cart) {
            $cart_item = CartItem::find($cart_item_id);
            if ($cart_item && $cart_item->cart_id == $cart->id) {
                $cart_item->delete();

                return [
                    'cart' => new CartResource($cart),
                    'cart_count' => self::getCartItemCount($cart),
                ];
            }
        }

        return false;
    }

    /**
     * @param  array{id: mixed, quantity: mixed}  $request
     * @return array{cart: CartResource, cart_count: int}
     *
     * @throws ValidationException
     * @throws ModelNotFoundException
     */
    public static function updateItemQuantity(array $request): array
    {
        Validator::make($request, [
            'quantity' => ['required', 'integer', 'min:1'],
        ])->validate();

        $cart = self::getSessionCart();
        $cart_item = $cart ? self::loadCartItems($cart)->find($request['id']) : null;
        if (! $cart_item) {
            throw new ModelNotFoundException()->setModel(CartItem::class, [$request['id']]);
        }
        $cart_item->update(['quantity' => $cart_item->limitQuantity((int) $request['quantity'])]);

        return [
            'cart' => new CartResource($cart),
            'cart_count' => self::getCartItemCount($cart),
        ];
    }

    /** @return Collection<int, PaymentMethod> */
    public static function getPaymentMethods(): Collection
    {
        return PaymentMethod::active()->get();
    }

    /**
     * @return mixed|string|void
     *
     * @throws \Throwable
     */
    public static function confirmPayment($payment, $request)
    {
        switch ($payment) {
            case 'bank':
                break;
            case 'paypal':
                return PayPalHelper::confirmPayment($request);
        }
    }
}
