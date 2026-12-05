<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasProductQuantityFields;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Domain\Product\ProductVariantPresenter;
use App\eraCms\Domain\Product\Traits\HasCombinations;
use App\eraCms\Domain\Product\Traits\HasCustomerPrice;
use App\eraCms\Domain\Website\Capability;
use App\eraCms\Tools\DatePresenter;
use App\eraCms\Tools\ValueObject\Form\DateObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Larastan reads model property types from the column types, and a `date`
 * column is a string there. This says what `casts()` already does.
 *
 * @property Carbon|null $available_at
 */
#[UseFactory(ProductVariantFactory::class)]
class ProductVariant extends Model implements HasFieldSpec
{
    use DatePresenter;
    use HasCombinations;
    use HasCustomerPrice;
    use HasFactory;
    use HasProductQuantityFields;
    use Mediable;
    use ProductVariantPresenter;

    /**
     * The relations to eager load on every query.
     */
    protected $with = ['combinations', 'product'];

    protected $fillable = [
        'product_id',
        'code',
        'ean13',
        'upc',
        'min_quantity',
        'max_quantity',
        'quantity',
        'quantity_step',
        'price',
        'is_default',
        'is_active',
        'available_for_order',
        'available_at',
        'sort',
    ];

    protected array $fieldspec = [];

    /**
     * @return array{available_at: 'date'}
     */
    protected function casts(): array
    {
        return [
            'available_at' => 'date',
        ];
    }

    /**
     * The Product relationship.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function getFieldSpec(): array
    {

        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->add('product_id', [
                'type' => 'integer',
                'required' => true,
                'default_value' => 0,
                'hidden' => 1,
                'label' => __('admin.label.product'),
                'display' => 1,
            ])
            ->add('price', [
                'type' => 'integer',
                'required' => true,
                'default_value' => 0,
                'hidden' => 0,
                'label' => __('admin.label.price'),
                'display' => 1,
                'step' => 0.01,
                'validation' => 'required|numeric|min:0',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
                'row-item' => 'start',
            ])
            ->add('code', [
                'type' => 'string',
                'required' => false,
                'hidden' => 0,
                'label' => __('admin.label.code'),
                'extraMsg' => __('admin.message.code_hint'),
                'display' => 1,
                'validation' => 'nullable|is_unique',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
                'row-item' => 'stop',
            ])
            ->add('ean13', [
                'type' => 'string',
                'required' => false,
                'hidden' => 0,
                'label' => __('admin.label.ean13'),
                'display' => 1,
                'validation' => 'nullable|size:13|is_unique',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
                'row-item' => 'start',
            ])
            ->add('upc', [
                'type' => 'string',
                'required' => false,
                'hidden' => 0,
                'label' => __('admin.label.upc'),
                'display' => 1,
                'validation' => 'nullable|size:12|is_unique',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
                'row-item' => 'stop',
            ])

            ->addWidgets(
                dataType: $this->getProductQuantityFields(inheritsFromProduct: true),
                condition: Capability::Store->configured()
            )
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('sort', new SortObject()->setOptions(['default_value' => 0]))
            ->add('available_for_order', [
                'type' => 'boolean',
                'required' => true,
                'default_value' => 1,
                'hidden' => 0,
                'label' => __('admin.label.available_for_order'),
                'display' => 1,
                'validation' => 'in:0,1',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
                'row-item' => 'start',
            ])
            ->add('available_at', [
                // `date`, not `string`: the column is cast, so the form has to
                // go through DateComponent to be shown as `d-m-Y`.
                'type' => 'date',
                'required' => false,
                'hidden' => 0,
                'label' => __('admin.label.available_at'),
                'display' => 1,
                'cssClass' => 'datepicker',
                'config' => DateObject::pickerConfig('d-m-Y'),
                'validation' => 'nullable|date_format:d-m-Y',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
                'row-item' => 'stop',
            ])
            ->add('is_active', [
                'type' => 'boolean',
                'required' => true,
                'default_value' => 0,
                'hidden' => 0,
                'label' => __('admin.label.is_active'),
                'display' => 1,
                'validation' => 'in:0,1',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
            ])
            ->add('is_default', [
                'type' => 'boolean',
                'required' => false,
                'default_value' => 0,
                'hidden' => 1,
                'label' => __('admin.label.is_default'),
                'display' => 1,
                'validation' => 'in:0,1',
                'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
            ])
            ->get();
    }
}
