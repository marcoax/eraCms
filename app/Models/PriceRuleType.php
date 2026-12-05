<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\PriceRuleTypeBuilder;
use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleTypeListService;
use App\eraCms\Optionable\HasListableTrait;
use App\eraCms\Optionable\Listable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\PriceRuleTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Listable(label: 'title', key: 'code', sort: 'sort')]
#[UseFactory(PriceRuleTypeFactory::class)]
#[UseEloquentBuilder(PriceRuleTypeBuilder::class)]
class PriceRuleType extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasListableTrait;
    use MaTranslatableHelperTrait, Translatable;
    use PriceRuleTypeListService;

    protected $fillable = [
        'code',
        'title',
        'description',
        'icon',
        'is_active',
        'sort',

    ];

    protected $with = ['translations'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'description',
    ];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->addStartItem(key: 'code', dataType: new InputObject(required: true))
            ->addValidation('code', ['required', 'Between:3,64', 'is_unique'])
            ->addStopItem(key: 'title', dataType : new InputObject(required: true))
            ->add(key: 'description', dataType : new WysiwygObject)
            ->add(key: 'sort', dataType : new SortObject)
            ->add(key: 'is_active', dataType : new CheckBoxObject)
            ->get();
    }
}
