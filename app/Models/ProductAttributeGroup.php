<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ProductAttributeGroupFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ProductAttributeGroupFactory::class)]
class ProductAttributeGroup extends Model implements HasFieldSpec
{
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Translatable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_attribute_groups';

    /**
     * The relations to eager load on every query.
     */
    protected $with = ['translations'];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['name', 'sort', 'type_id'];

    /**
     * The attributes that are translatable.
     *
     * @var string[]
     */
    public array $translatedAttributes = ['name'];

    /**
     * The array with the fields specifications.
     */
    protected array $fieldspec = [];

    /**
     * Perform any actions required after the model boots.
     */
    protected static function booted(): void
    {
        // Make sure to remove the related attribute values to avoid orphaned data.
        static::deleting(function ($attribute_group) {
            $attribute_group->values()->delete();
        });
    }

    /**
     * The ProductAttributeGroupType relationship.
     *
     * @return BelongsTo<ProductAttributeGroupType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ProductAttributeGroupType::class, 'type_id');
    }

    /**
     * The ProductAttribute relationship.
     */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort');
    }

    /**
     * This method is used to build the fieldspec.
     */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->add('type_id', RelationObject::fromArray(
                ProductAttributeGroupType::class, [

                    'required' => true,
                ]), 'type')
            ->add('name', new InputObject)
            ->add('sort', new SortObject(required: true))
            ->addValidation('sort', ['required', 'integer', 'min:0'])
            ->get();

    }
}
