<?php

namespace App\Models;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasProductQuantityFields;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\ProductBuilder;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Domain\Product\Facades\ProductManager;
use App\eraCms\Domain\Product\ProductPresenter;
use App\eraCms\Domain\Product\Traits\HasCustomerPrice;
use App\eraCms\Domain\Product\Traits\HasVariants;
use App\eraCms\Domain\Store\PriceRules\HasPriceRules;
use App\eraCms\Domain\Website\Capability;
use App\eraCms\SeoTools\PageMetaContent;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Tools\ValueObject\NumberStepper;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[UseFactory(ProductFactory::class)]
#[UseEloquentBuilder(ProductBuilder::class)]
class Product extends Model implements PageMetaContent
{
    use HasCustomerPrice;
    use HasFactory;
    use HasPriceRules, HasProductQuantityFields;
    use HasSeoFields;
    use HasVariants;
    use MaTranslatableHelperTrait;
    use Mediable;
    use ProductPresenter;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = ['category_id', 'code', 'ean13', 'full_price', 'is_promo', 'on_sale',
        'min_quantity', 'max_quantity', 'quantity', 'quantity_step',
        'price', 'title', 'subtitle', 'description', 'video', 'slug', 'sort', 'is_active', 'permalink', 'doc',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title', 'slug', 'subtitle', 'description',
        'seo_title', 'seo_description', 'seo_no_index', 'permalink',
    ];

    public array $sluggable = ['slug' => ['field' => 'title', 'updatable' => false, 'translatable' => 1]];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model');
    }

    /**
     * This method is used to sync the variants.
     */
    public function saveVariants($variants): void
    {
        if (! is_null($variants)) {
            ProductManager::for($this)->updateVariants($variants);
        }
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
            ->add('on_sale', new CheckBoxObject, 'on_sale')
            ->add('category_id', RelationObject::category(['required' => true]), 'Category')
            ->addStartItem('code', new InputObject(required: false), 'sku')
            ->addStopItem('ean13', new InputObject)
            ->addValidation('code', ['nullable', 'is_unique'])
            ->addValidation('ean13', ['nullable', 'is_unique'])
            ->addStartItem(
                'price',
                new NumberObject(
                    required: true,
                    cssClassElement: 'col-span-12 md:col-span-4',
                    numberStepper: new NumberStepper(step: 0.01))
            )
            ->addStopItem(
                'full_price',
                new NumberObject(
                    extraMsg: trans('admin.message.full_price'),
                    cssClassElement: 'col-span-12 md:col-span-4', numberStepper: new NumberStepper(step: 0.01)
                )
            )
            ->add('title', new InputObject(required: true))
            ->add('slug', new InputObject)
            ->add('permalink', new InputObject)
            ->add('subtitle', new InputObject)
            ->add('description', new WysiwygObject)
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('doc', new MediaDocUploadObject(folder: $this->getMediaFolder()))
            ->add('video', new InputObject)

            /* Admin follows the configured store switch, not the effective Capability */
            ->addWidgets(
                dataType: $this->getProductQuantityFields(),
                condition: Capability::Store->configured()
            )
            ->addStartItem('sort', new SortObject)
            ->addStopItem('is_active', new CheckBoxObject)
            ->add('variant', [
                'type' => 'relation',
                'model' => ProductVariant::class,
                'relation_name' => 'variants',
                'foreign_key' => 'id',
                'label_key' => 'code',
                'label' => 'Variant',
                'required' => false,
                'display' => 0,
                'hidden' => 1,
                'multiple' => 1,
                'validation' => $this->variantListValidationRules(),
            ])

            ->addWidgets($this->getSeoAdminFields())
            ->get();

    }
}
