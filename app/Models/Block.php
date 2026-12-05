<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Block\BlockPresenter;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\HiddenObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\BlockFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Class Block.
 */
#[UseFactory(BlockFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Block extends Model implements HasFieldSpec
{
    use BlockPresenter;
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Mediable;
    use Translatable;

    protected $with = ['translations'];

    public array $cloneable_relations = ['translations'];

    protected $fillable = [
        'model_id',
        'model_type',
        'template_id',
        'btn_title',
        'title',
        'subtitle',
        'description',
        'color',
        'doc',
        'image',
        'video',
        'link',
        'sort',
        'is_active',
        'translatables',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATIONS
    |--------------------------------------------------------------------------
    */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'template_id', 'id');
    }

    public function resolveMorphModelClass(): string
    {
        $model = (request()->has('model')) ? request()->get('model') : 'article';

        return get_class(getModelFromString($model));
    }

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'description',
        'subtitle',
        'btn_title',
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
            ->add(key: 'model_type', dataType : new HiddenObject(default_value: $this->resolveMorphModelClass()))
            ->add(key: 'model_id', dataType : new HiddenObject(default_value: request()->get('model_id')))
            ->add(key: 'template_id', dataType : RelationObject::template(['filter' => ['domain' => 'block_template']]))
            ->add(key: 'title', dataType : new InputObject(required: true))
            ->add(key: 'subtitle', dataType : new InputObject)
            ->add(key: 'description', dataType : new WysiwygObject)
            ->add(key: 'btn_title', dataType : new InputObject()->setOptions(['cssClassElement' => 'col-span-12 md:col-span-4']))
            ->add(key: 'link', dataType : new InputObject, label: 'btn_link')
            ->add(key: 'image', dataType : new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add(key: 'doc', dataType : new MediaDocUploadObject(folder: $this->getMediaFolder()))->add(key: 'video', dataType : new InputObject)
            ->add(key: 'sort', dataType : new SortObject)
            ->add(key: 'is_active', dataType : new CheckBoxObject)
            ->get();
    }
}
