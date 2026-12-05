<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Store\Cart\HasCartItem;
use App\eraCms\Domain\Store\Support\HasMetaInfo;
use App\eraCms\Domain\Store\Wishlist\WishlistItemPresenter;
use Database\Factories\WishlistItemFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(WishlistItemFactory::class)]
class WishlistItem extends Model implements HasFieldSpec
{
    use HasCartItem ,HasMetaInfo, WishlistItemPresenter;
    use HasFactory;

    protected $fillable = [
        'wishlist_id',
        'product_code',
        'product_variant_id',
        'quantity',
        'description',
        'note',
    ];

    protected array $fieldspec = [];

    public array $sluggable = [];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_code', 'code');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'id');
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
