<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\DomainBuilder;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\DomainFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Domain.
 */
#[UseFactory(DomainFactory::class)]
#[UseEloquentBuilder(DomainBuilder::class)]
class Domain extends Model implements HasFieldSpec
{
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Translatable;

    protected $with = ['translations'];

    public array $translatedAttributes = ['title'];

    protected $fillable = ['domain', 'title', 'value', 'is_active', 'sort'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {

        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'domain', dataType : new InputObject)
            ->add(key: 'title', dataType : new InputObject(required: true))
            ->add(key: 'value', dataType : new InputObject(required: true))
            ->add(key: 'sort', dataType : new SortObject)
            ->add(key: 'is_active', dataType : new CheckBoxObject)
            ->get();

    }
}
