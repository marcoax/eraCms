<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Optionable\HasListableTrait;
use App\eraCms\Optionable\Listable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\HiddenObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use Database\Factories\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Country.
 */
#[Listable(label: 'name')]
#[UseFactory(CountryFactory::class)]
class Country extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasListableTrait;

    protected $fillable = ['name', 'iso_code', 'id_continent', 'eu', 'vat', 'is_active', 'created_by', 'updated_by'];

    protected array $fieldspec = [];

    public function company(): HasMany
    {
        return $this->hasMany(Company::class, 'iso_code', 'country_code');
    }

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {

        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'name', dataType : new InputObject(required: true))
            ->add(key: 'iso_code', dataType : new InputObject(required: true))
            ->addValidation(key: 'iso_code', validationRules : ['required', 'Between:1,3', 'is_unique'])
            ->add(key: 'vat', dataType : new NumberObject(required: true), label: 'Vat %')
            ->addWidgetsComponent(key: 'id_continent', dataType : new HiddenObject)
            ->add(key: 'eu', dataType : new CheckBoxObject, label: 'EU')
            ->add(key: 'is_active', dataType : new CheckBoxObject)
            ->get();
    }
}
