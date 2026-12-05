<?php

namespace App\eraCms\Resources;

use App\eraCms\Domain\Store\Features;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Illuminate\Support\Arr;

/**
 * JSON:API contract for products on the developer API, the same on list
 * and detail.
 *
 * The storefront keeps its own plain resource
 * (`Domain/Product/Resources/ProductResource`, consumed by the Vue catalogue);
 * the split is by surface, by design. The cart has a third, unrelated
 * `ProductResource` in this same namespace — the plural name follows
 * `LinksResource` and says which surface this one serves.
 *
 * `permalink` comes from `getPermalinkWithoutSaving()`: `getPermalink()`
 * persists the value when it is missing, so serving it would make every GET
 * write once per product.
 *
 * @property-read string $display_label
 *
 * @mixin Product
 */
class ProductsResource extends JsonApiResource
{
    /**
     * The one declaration of the relationships (R13): `relationshipNames()` derives
     * the controller's eager loads from it (R38), `toRelationships()` what it serves.
     */
    public array $relationships = [
        'category' => CategoryResource::class,
        'variants' => ProductVariantsResource::class,
    ];

    /**
     * The relation names this resource may serve: `variants` only with the
     * advanced product (`Features::hasAdvancedProduct()`), otherwise it is an
     * undeclared include, ignored like any other.
     *
     * @return list<string>
     */
    public static function relationshipNames(): array
    {
        $names = array_keys(get_class_vars(self::class)['relationships']);

        return Features::hasAdvancedProduct() ? $names : array_values(array_diff($names, ['variants']));
    }

    /**
     * `variants` are the active ones in their public order, never the whole relation.
     *
     * @return array<string, \Closure|class-string<JsonApiResource>>
     */
    public function toRelationships(Request $request): array
    {
        $relationships = Arr::only($this->relationships, self::relationshipNames());

        if (isset($relationships['variants'])) {
            $relationships['variants'] = fn (Product $product): AnonymousResourceCollection => $this->relationships['variants']::collection(
                $product->orderedActiveVariants()
            );
        }

        return $relationships;
    }

    /**
     * `upc`, `is_promo`, `available_for_order`, `available_at` and `replaced_code`
     * have no column on `products`: they are in the agreed whitelist
     * (option A, everything the legacy detail served) and are always null today.
     *
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        $limits = $this->quantityLimits();

        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'display_label' => $this->display_label,
            'slug' => $this->slug,
            'permalink' => $this->getPermalinkWithoutSaving(app()->getLocale()),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'category_id' => $this->category_id,
            'code' => $this->code,
            'replaced_code' => $this->resource->getAttribute('replaced_code'),
            'ean13' => $this->ean13,
            'upc' => $this->resource->getAttribute('upc'),
            'sort' => $this->sort,
            'price' => StoreHelper::formatPrice($this->customer_price),
            'full_price' => $this->full_price === null ? null : StoreHelper::formatPrice($this->full_price),
            'is_promo' => $this->resource->getAttribute('is_promo'),
            'on_sale' => $this->on_sale,
            'price_rule_badge' => $this->priceRuleBadge(),
            'quantity' => $this->quantity,
            'available_for_order' => $this->resource->getAttribute('available_for_order'),
            'available_at' => $this->resource->getAttribute('available_at'),
            'is_active' => (bool) $this->is_active,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'suggest_label' => $this->suggestLabel(),
            'min' => $limits['min'],
            'max' => $limits['max'],
            'step' => $limits['step'],
        ];
    }
}
