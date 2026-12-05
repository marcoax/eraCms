<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Address\AddressPresenter;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(AddressFactory::class)]
class Address extends Model implements HasFieldSpec
{
    use AddressPresenter;
    use HasFactory;

    protected $with = ['country'];

    protected $fillable = [
        'title',
        'firstname',
        'lastname',
        'user_id',
        'street',
        'number',
        'zip_code',
        'city',
        'province',
        'country_id',
        'phone',
        'mobile',
        'email',
        'vat',
    ];

    protected array $fieldspec = [];

    public array $sluggable = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
