<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ProductAttributeGroupTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(ProductAttributeGroupTypeFactory::class)]
class ProductAttributeGroupType extends Model implements HasFieldSpec
{
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Translatable;

    protected array $fieldspec = [];

    /**
     * The relations to eager load on every query.
     */
    protected $with = ['translations'];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['code', 'title'];

    /**
     * The attributes that are translatable.
     */
    public array $translatedAttributes = ['title'];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'code', dataType : new InputObject(required: true))
            ->addValidation(key: 'code', validationRules: ['required', 'is_unique'])
            ->add(key: 'title', dataType : new InputObject(required: true))
            ->get();
    }
}
