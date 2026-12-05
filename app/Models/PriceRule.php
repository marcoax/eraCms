<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Domain\Store\Discounts\DiscountBuilder;
use App\eraCms\Domain\Store\PriceRules\PriceRulePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use Database\Factories\PriceRuleFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(PriceRuleFactory::class)]
#[UseEloquentBuilder(DiscountBuilder::class)]
class PriceRule extends Model implements HasFieldSpec
{
    use HasFactory;
    use PriceRulePresenter;

    public const string QUANTITY_TIER = 'product_quantity';

    public const string THREE_FOR_TWO = '3x2';

    /** The types the store applies. */
    public const array TYPES = [self::QUANTITY_TIER, self::THREE_FOR_TWO];

    protected $fillable = [
        'code',
        'company_code',
        'amount',
        'description',
        'from_quantity',
        'to_quantity',
        'type',
        'is_active',
    ];

    protected $appends = ['label'];

    protected array $fieldspec = [];

    protected $with = ['price_rule_type'];
    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */

    public function price_rule_type(): BelongsTo
    {
        return $this->belongsTo(PriceRuleType::class, 'type', 'code');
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
            ->add('code', [
                'type' => 'string',
                'required' => false,
                'hidden' => 1,
                'label' => trans('admin.label.code'),
                'display' => 0,
            ])
            ->add('company_code', [
                'type' => 'string',
                'required' => false,
                'hidden' => 0,
                'label' => trans('admin.label.company_code'),
                'display' => 1,
            ])
            ->add('type', [
                'type' => 'string',
                'model' => Domain::class,
                'foreign_key' => 'value',
                'label_key' => 'title',
                'filter' => ['domain' => 'discount'],
                'required' => false,
                'label' => trans('admin.label.discount_type'),
                'hidden' => 1,
                'display' => 1,
            ])

            ->add('description', [
                'type' => 'string',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.description'),
                'display' => 1,
                'row-item' => 'start',
                'cssClassElement' => 'col-span-12 lg:col-span-3',
            ])
            ->add('price', [
                'type' => 'integer',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.value'),
                'display' => 1,
                'step' => 0.01,
                'row-item' => 'end',
                'cssClassElement' => 'col-span-12 lg:col-span-3',
            ])
            ->add('from_quantity', [
                'type' => 'integer',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.from_quantity'),
                'display' => 1,
                'step' => 0.01,
                'row-item' => 'start',
                'cssClassElement' => 'col-span-12 lg:col-span-3',
            ])
            ->add('to_quantity', [
                'type' => 'integer',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.to_quantity'),
                'display' => 1,
                'step' => 0.01,
                'row-item' => 'end',
                'cssClassElement' => 'col-span-12 lg:col-span-3',
            ])
            ->add('is_active', new CheckBoxObject)
            ->get();

    }
}
