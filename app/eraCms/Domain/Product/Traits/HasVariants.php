<?php

namespace App\eraCms\Domain\Product\Traits;

use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Illuminate\Validation\NestedRules;
use Illuminate\Validation\Rule;

trait HasVariants
{
    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->chaperone();
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variantsSortedByDefault(): HasMany
    {
        return $this->variants()->orderByDesc('is_default')->orderBy('sort');
    }

    /**
     * Constrains an eager load of `variants` to what `orderedActiveVariants()` keeps, in
     * its order, so inactive rows are never hydrated. `ProductVariant::$with['product']`
     * is dropped: `chaperone()` already sets the parent being loaded (R18).
     *
     * @param  HasMany<ProductVariant, static>  $variants
     */
    public static function constrainToOrderedActiveVariants(HasMany $variants): void
    {
        $variants->without('product')
            ->where('is_active', 1)
            ->orderByDesc('is_default')
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * The variants a customer may see, from the loaded `variants` relation: active only,
     * the default first, then by `sort` (NULL before any value, as SQL sorts it), then by id,
     * so the order is total (R39).
     * Active variants that cannot be ordered stay: `isOrderable()` says so per variant.
     * `constrainToOrderedActiveVariants()` is the same rule as a query, for the eager load;
     * this one still applies it, since the relation may be loaded whole.
     *
     * @return Collection<int, ProductVariant>
     */
    public function orderedActiveVariants(): Collection
    {
        return $this->variants
            ->filter(fn (ProductVariant $variant): bool => (int) $variant->is_active === 1)
            ->sortBy([
                ['is_default', 'desc'],
                fn (ProductVariant $a, ProductVariant $b): int => [$a->sort !== null, $a->sort] <=> [$b->sort !== null, $b->sort],
                ['id', 'asc'],
            ])
            ->values();
    }

    public function defaultVariant(): HasOne
    {
        return $this->hasOne(ProductVariant::class)->ofMany([
            'is_default' => 'max',
            'id' => 'min',
        ]);
    }

    public function hasVariants(): bool
    {
        return (bool) $this->variants()->count();
    }

    public function addVariant(): ProductVariant
    {
        return $this->variants()->create(
            [
                'price' => $this->price,
                'quantity' => 100,
                'is_active' => 1,
            ]
        );
    }

    /**
     * The rules of the variant fields edited in the product's combination list
     * (`variant[id][code]`, `variant[id][is_active]`), matching the variant's own
     * field spec: each code is unique among the variants, its own variant excluded,
     * and among the codes submitted together.
     *
     * @return array<string, list<string>|NestedRules>
     */
    public function variantListValidationRules(): array
    {
        return [
            'variant.*.code' => Rule::forEach(fn (mixed $code, string $attribute): array => [
                'nullable',
                'distinct:strict',
                Rule::unique('product_variants', 'code')->ignore(Str::between($attribute, 'variant.', '.code')),
            ]),
            'variant.*.is_active' => ['in:0,1'],
        ];
    }
}
