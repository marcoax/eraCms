<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Builders\CartItemBuilder;
use App\eraCms\Domain\Store\Cart\CartItemPresenter;
use App\eraCms\Domain\Store\Cart\HasCartItem;
use Database\Factories\CartItemFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(CartItemFactory::class)]
#[UseEloquentBuilder(CartItemBuilder::class)]
class CartItem extends Model implements HasFieldSpec
{
    use CartItemPresenter;
    use HasCartItem;
    use HasFactory;

    protected $with = ['variant', 'product'];

    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'quantity',
    ];

    protected array $fieldspec = [];

    public array $sluggable = [];

    /** @return Attribute<float, never> */
    protected function price(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->item->customer_price
        );
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'id');
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function order_item(): HasOne
    {
        return $this->hasOne(OrderItem::class);
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
