<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Store\Shipping\ShipmentMethodPresenter;
use App\eraCms\Domain\Store\Shipping\ShippingModuleOptions;
use App\eraCms\Domain\Store\Shipping\ShippingModuleRegistry;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\JsonTextAreaObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\SelectObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ShipmentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Class ShipmentMethod.
 *
 * @property string $module id in the ShippingModuleRegistry
 * @property array<string, mixed>|null $options the module's operational options, never credentials
 */
#[UseFactory(ShipmentMethodFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class ShipmentMethod extends Model implements HasFieldSpec
{
    use HasFactory;
    use MaTranslatableHelperTrait;
    use ShipmentMethodPresenter;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = [
        'title',
        'description',
        'fee',
        'free_shipping_from',
        'sort',
        'is_active',
        'has_notes',
        'module',
        'options',
    ];

    protected array $fieldspec = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'description',
    ];

    public array $sluggable = [
        'slug' => ['field' => 'title', 'updatable' => false, 'translatable' => 1],
    ];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        $registry = app(ShippingModuleRegistry::class);
        $modules = $registry->labels();

        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'title', dataType: new InputObject(required: true))
            ->add(key: 'description', dataType: new WysiwygObject(required: true))
            ->addStartItem(key: 'fee', dataType: new InputObject)
            ->addStopItem(key: 'free_shipping_from', dataType: new NumberObject)
            ->add(key: 'sort', dataType: new SortObject)
            ->add(key: 'is_active', dataType: new CheckBoxObject, label: 'active')
            ->add(key: 'has_notes', dataType: new CheckBoxObject)
            ->add(key: 'module', dataType: new SelectObject(select_data: $modules, default_value: 'standard'))
            ->addValidation('module', ['required', Rule::in(array_keys($modules))])
            ->add(key: 'options', dataType: new JsonTextAreaObject)
            ->addValidation('options', [new ShippingModuleOptions($registry)])
            ->get();

    }
}
