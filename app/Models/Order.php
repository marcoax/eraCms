<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Store\Order\OrderPresenter;
use App\eraCms\Domain\Store\OrderNotificationPresenter;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property-read list<string> $products_display
 * @property Carbon|null $notified_at
 * @property-read string|null $notified_at_display
 */
#[UseFactory(OrderFactory::class)]
class Order extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasUuids;
    use OrderNotificationPresenter;
    use OrderPresenter;

    const int ORDER_STATUS_SENT = 1;

    protected $with = ['user'];

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    protected $fillable = [
        'user_id',
        'cart_id',
        'payment_id',
        'payment_fee',
        'status_id',
        'shipping_method_id',
        'shipping_notes',
        'shipping_method',
        'reference',
        'products_cost',
        'shipping_cost',
        'discount_amount',
        'vat_cost',
        'total_cost',
        'billing_address_id',
        'shipping_address_id',
        'billing_formatted_address',
        'shipping_formatted_address',
        'discount_code',
        'reference',
        'notes',
        'token',
    ];

    protected array $fieldspec = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notified_at' => 'datetime',
        ];
    }

    public array $sluggable = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order_items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function billing_address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'billing_address_id');
    }

    public function shipping_address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(OrderStatus::class, 'status_id');
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class, 'discount_code', 'code');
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

    public function scopeList($query)
    {
        return $query->with(['order_items', 'payment', 'billing_address', 'shipping_address']);
    }
}
