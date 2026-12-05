<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Domain\Product\ProductAttributePresenter;
use App\eraCms\Tools\ValueObject\Form\ColorPickerObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ProductAttributeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ProductAttributeFactory::class)]
class ProductAttribute extends Model implements HasFieldSpec
{
    use HasFactory;
    use MaTranslatableHelperTrait;
    use ProductAttributePresenter;
    use Translatable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_attributes';

    protected $with = ['translations', 'group'];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['name', 'color', 'sort', 'product_attribute_group_id'];

    /**
     * The attributes that are translatable.
     */
    public array $translatedAttributes = ['name'];

    /**
     * The array with the fields specifications.
     */
    protected array $fieldspec = [];

    /**
     * The ProductAttributeGroup relationship.
     *
     * @return BelongsTo<ProductAttributeGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductAttributeGroup::class, 'product_attribute_group_id')->orderBy('sort');
    }

    /**
     * This method is used to build the fieldspec.
     */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->add('product_attribute_group_id', new RelationObject(
                model: ProductAttributeGroup::class,
                label_key: 'name',
                required: true), 'attribute'
            )
            ->addStartItem('name', new InputObject(required: true), 'attribute_value')
            ->addStopItem('color', new ColorPickerObject)
            ->add('sort', new SortObject)
            ->get();

    }
}
