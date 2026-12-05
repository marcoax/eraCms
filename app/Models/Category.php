<?php

namespace App\Models;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Category\CategoryPresenter;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Optionable\HasListableTrait;
use App\eraCms\Optionable\Listable;
use App\eraCms\SeoTools\PageMetaContent;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Listable(label: 'title', active: 'is_active')]
#[UseFactory(CategoryFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Category extends Model implements PageMetaContent
{
    use CategoryPresenter;
    use HasFactory;
    use HasListableTrait;
    use HasSeoFields;
    use MaTranslatableHelperTrait;
    use Mediable;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = ['title', 'description', 'abstract', 'image', 'slug', 'sort', 'is_active', 'parent_id'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = ['title', 'slug', 'description', 'seo_title', 'seo_description'];

    public array $sluggable = ['slug' => ['field' => 'title', 'updatable' => false, 'translatable' => true]];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model')->chaperone();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->chaperone();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'id');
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
            ->addRaw(key: 'parent_id', dataType: RelationObject::category())
            ->add(key: 'title', dataType: new InputObject(required: true))
            ->add(key: 'slug', dataType: new InputObject)
            ->add(key: 'description', dataType: new WysiwygObject)
            ->add(key: 'image', dataType: new MediaFileUploadObject(folder: $this->getMediaFolder()))
            ->add(key: 'sort', dataType: new SortObject)
            ->add(key: 'is_active', dataType: new CheckBoxObject)
            ->addWidgets($this->getSeoAdminFields())
            ->get();

    }

    /*
    |--------------------------------------------------------------------------
    |  Scopes & Mutator
    |--------------------------------------------------------------------------
    */

    public function scopePublished($query)
    {
        $query->where('is_active', '=', 1)->orderBy('sort', 'ASC');
    }
}
