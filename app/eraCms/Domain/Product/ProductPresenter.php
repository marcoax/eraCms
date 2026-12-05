<?php

namespace App\eraCms\Domain\Product;

use App\eraCms\Domain\Product\Support\ProductTitle;
use App\eraCms\SeoTools\SeoPermalinkResolver;
use App\Models\PriceRule;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Collection;

trait ProductPresenter
{
    use SeoPermalinkResolver;

    public function getInfoPermalink()
    {
        return url_locale('/contacts/?product_id='.$this->id);
    }

    protected function displayLabel(): Attribute
    {
        return new Attribute(
            get: fn ($value) => (string) new ProductTitle($this)
        );
    }

    protected function label(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->title
        );
    }

    protected function imageUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => ($this->image) ? era_image_url($this->image, config('eraCms.image.large'), $this->getMediaFolder()) : '',
        );
    }

    /**
     * Square image candidates for catalogue cards, with widths in pixels.
     *
     * @return array{src: ?string, srcset: ?string}
     */
    public function catalogCardImages(): array
    {
        if (! $this->image) {
            return ['src' => null, 'srcset' => null];
        }

        $preset = config('eraCms.image.square');
        $folder = $this->getMediaFolder();
        $src = era_image_url($this->image, $preset, $folder);
        $smallWidth = config('eraCms.image.catalog_card_small_width');

        if ($smallWidth <= 0 || $smallWidth >= $preset['w']) {
            return ['src' => $src, 'srcset' => null];
        }

        $small = era_image_url($this->image, array_replace($preset, ['w' => $smallWidth, 'h' => $smallWidth]), $folder);

        return ['src' => $src, 'srcset' => "$small {$smallWidth}w, $src {$preset['w']}w"];
    }

    public function getThumbImage()
    {
        return era_image_url($this->image, config('eraCms.image.small'), $this->getMediaFolder());
    }

    protected function imageThumbUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => ($this->image) ? url($this->getThumbImage()) : ''
        );
    }

    /**
     * The search suggest box label (`suggest_label`): code, then title.
     */
    public function suggestLabel(): string
    {
        return $this->code.' '.$this->title;
    }

    /**
     * Whether the product can go into a cart: active and with a code.
     */
    public function isPurchasable(): bool
    {
        return (int) $this->is_active === 1 && (bool) $this->code;
    }

    /**
     * The order limits of this product, or of its cart line with $variant: each value comes from the
     * variant, else the product, else the default; zero and null count as not set. Without
     * the `eraCms.store.cart.max_quantity` key (an older store config, a stale config cache) the
     * default maximum is 1000. The maximum is never below the minimum, so a variant minimum above an
     * inherited maximum, or a nonpositive configured default, still leaves one valid quantity: the minimum.
     *
     * @return array{min: int, max: int, step: int}
     */
    public function quantityLimits(?ProductVariant $variant = null): array
    {
        $resolve = fn (string $column, int $default): int => ((int) $variant?->{$column}) ?: ((int) $this->{$column}) ?: $default;
        $min = $resolve('min_quantity', 1);

        return [
            'min' => $min,
            'max' => max($min, $resolve('max_quantity', (int) config('eraCms.store.cart.max_quantity', 1000))),
            'step' => $resolve('quantity_step', 1),
        ];
    }

    /**
     * Correct a cart line quantity with the rule the Vue stepper applies (`useQuantityStepper`, kept in
     * step by tests/Fixtures/quantity-limit-cases.json):
     * at or above the maximum it becomes the maximum, at or below the minimum the minimum. Between
     * these bounds it rounds up to the next step, stopping at the maximum.
     */
    public function limitQuantity(int $quantity, ?ProductVariant $variant = null): int
    {
        ['min' => $min, 'max' => $max, 'step' => $step] = $this->quantityLimits($variant);

        return match (true) {
            $quantity >= $max => $max,
            $quantity <= $min => $min,
            default => min($max, (int) ceil($quantity / $step) * $step),
        };
    }

    public function priceRuleBadge(): ?string
    {
        $types = $this->activePriceRules()->pluck('type');

        return match (true) {
            $types->contains(PriceRule::THREE_FOR_TWO) => __('price_rules.three_for_two'),
            $types->contains(PriceRule::QUANTITY_TIER) => __('price_rules.quantity_tiers_badge'),
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public function quantityTierLabels(): array
    {
        return $this->activePriceRules()
            ->where('type', PriceRule::QUANTITY_TIER)
            ->map(fn (PriceRule $rule): string => $rule->tierLabel())
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, PriceRule>
     */
    private function activePriceRules(): Collection
    {
        return $this->price_rules->where('is_active', true)->sortBy('from_quantity');
    }
}
