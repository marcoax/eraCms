<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Store\Order\OrderItemPresenter;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model implements HasFieldSpec
{
    use HasUuids;
    use OrderItemPresenter;

    protected $fillable = [
        'order_id',
        'cartitem_id',
        'product_id',
        'product_variant_id',
        'product_title',
        'product_description',
        'quantity',
        'price',
        'reduction_amount',
        'reduction_label',
        'final_price',
        'total_price',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'id');
    }

    public function cart_item(): BelongsTo
    {
        return $this->belongsTo(CartItem::class, 'cart_item_id', 'id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }

    public function scopeList($query)
    {
        return $query->with('product')->orderBy('created_at');
    }
}
