<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(PaymentFactory::class)]
class Payment extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $with = ['payment_method'];

    protected $fillable = [
        'order_id',
        'is_paid',
        'payment_method_id',
        'code',
        'transaction',
        'gateway_order',
        'gateway_payer',
        'notes',
    ];

    protected array $fieldspec = [];

    public array $sluggable = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment_method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
