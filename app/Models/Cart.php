<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Builders\CartBuilder;
use App\eraCms\Domain\Store\Cart\CartActionTrait;
use App\eraCms\Domain\Store\Cart\CartPresenter;
use App\eraCms\Domain\Store\Cart\CartStepTrait;
use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Class Cart.
 */
#[UseFactory(CartFactory::class)]
#[UseEloquentBuilder(CartBuilder::class)]
class Cart extends Model implements HasFieldSpec
{
    use CartActionTrait, CartPresenter, CartStepTrait;
    use HasFactory;

    protected $fillable = ['user_id', 'status',
        'payment_method_id', 'shipping_method_id',
        'billing_address_id', 'shipping_address_id', 'shipping_notes', 'notes', 'payment_fee',
        'discount_code', 'token',
    ];

    protected array $fieldspec = [];

    protected $appends = ['discount_amount', 'discount_type', 'discount_label'];

    public array $sluggable = [];

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class, 'discount_code', 'code');
    }

    /** @return BelongsTo<Address, $this> */
    public function shipping_address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_address_id', 'id');
    }

    public function billing_address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'billing_address_id', 'id');
    }

    public function display_billing_address(): BelongsTo
    {
        return ($this->billing_address_id != '') ? $this->billing_address() : $this->shipping_address();
    }

    /** @return HasMany<CartItem, $this> */
    public function cart_items(): HasMany
    {
        return $this->hasMany(CartItem::class)->chaperone();
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function payment_method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /** @return BelongsTo<ShipmentMethod, $this> */
    public function shipping_method(): BelongsTo
    {
        return $this->belongsTo(ShipmentMethod::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
