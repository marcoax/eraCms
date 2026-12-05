<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Optionable\HasListableTrait;
use App\eraCms\Optionable\Listable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use Database\Factories\ProvinceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Listable(label: 'title', key: 'code', filters: ['country_iso_code'])]
#[UseFactory(ProvinceFactory::class)]
class Province extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasListableTrait;

    protected $fillable = ['title', 'code', 'state_id', 'country_iso_code', 'is_active'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_iso_code', 'iso_code');
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'province_code', 'code');
    }

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    /**
     * @throws \Exception
     */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add('country_iso_code', RelationObject::country(), 'country')
            ->add('state_id', new RelationObject(model: State::class), 'State/Regione')
            ->add('title', new InputObject(required: true))
            ->add('code', new InputObject(required: true))
            ->add('is_active', new CheckBoxObject)
            ->get();

    }
}
