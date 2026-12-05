<?php

namespace App\Models;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\ProjectBuilder;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Domain\Project\ProjectPresenter;
use App\eraCms\Domain\Tag\Taggable;
use App\eraCms\SeoTools\PageMetaContent;
use App\eraCms\Tools\TitlePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ProjectFactory::class)]
#[UseEloquentBuilder(ProjectBuilder::class)]
class Project extends Model implements PageMetaContent
{
    use HasFactory;
    use HasSeoFields;
    use MaTranslatableHelperTrait;
    use Mediable;
    use ProjectPresenter;
    use Taggable;
    use TitlePresenter;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = [
        'category_id',
        'title',
        'subtitle', 'description', 'abstract', 'video',
        'slug', 'sort', 'is_active', 'permalink', 'doc',
        'image'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = ['title', 'slug', 'subtitle', 'description', 'abstract',
        'seo_title', 'seo_description', 'seo_no_index',
        'permalink', ];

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

    public function getAllCategories(): HasMany
    {
        return $this->hasMany(Category::class)->chaperone();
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
            ->add('tag', RelationObject::tags())
            ->add('category_id', RelationObject::category(), 'Category')
            ->add('title', new InputObject(required: true))
            ->add('slug', new InputObject)
            ->add('subtitle', new InputObject)
            ->add('abstract', new WysiwygObject)
            ->add('description', new WysiwygObject)
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('permalink', new InputObject)
            ->add('doc', new MediaDocUploadObject(folder: $this->getMediaFolder()))
            ->add('video', new InputObject)
            ->add('sort', new SortObject)
            ->add('is_active', new CheckBoxObject)
            ->addWidgets($this->getSeoAdminFields())
            ->get();

    }
}
