<?php

namespace App\Models;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\NewsBuilder;
use App\eraCms\Domain\Block\Blockable;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Domain\News\NewsPresenter;
use App\eraCms\Domain\Tag\Taggable;
use App\eraCms\SeoTools\PageMetaContent;
use App\eraCms\Tools\DatePresenter;
use App\eraCms\Tools\SharePresenter;
use App\eraCms\Tools\TitlePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use App\eraCms\Tools\ValueObject\Form\FileManagerObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\LinkObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\VueObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\NewsFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $published_at
 */
#[UseFactory(NewsFactory::class)]
#[UseEloquentBuilder(NewsBuilder::class)]
class News extends Model implements PageMetaContent
{
    use Blockable;
    use DatePresenter;
    use HasFactory;
    use HasSeoFields;
    use MaTranslatableHelperTrait;
    use Mediable;
    use NewsPresenter;
    use SharePresenter;
    use Taggable;
    use TitlePresenter;
    use Translatable;

    protected $with = ['translations'];

    public array $cloneable_relations = ['translations', 'tags'];

    public array $clone_exempt_attributes = ['slug'];

    protected $fillable = ['title', 'subtitle', 'description', 'slug',
        'link', 'video', 'doc', 'image_media_id', 'published_at', 'sort', 'is_active', ];

    protected array $fieldspec = [];

    /**
     * @return array{published_at: 'date'}
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = ['title', 'subtitle', 'slug', 'description', 'seo_title', 'seo_description'];

    public array $sluggable = ['slug' => ['field' => 'title', 'updatable' => false]];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add('published_at', new DatePickerObject(default_value: Carbon::now()->format('d-m-Y')))
            ->addStartItem('title', new InputObject(required: true))
            ->addValidation('title', ['required', 'string', 'max:255'])
            ->addStopItem('subtitle', new InputObject)
            ->addValidation('subtitle', ['nullable', 'string', 'max:255'])
            ->add('slug', new VueObject(componentName : 'clearable-input-component'))
            ->add('description', new WysiwygObject)
            ->add('tag', RelationObject::tags())
            ->add('link', new LinkObject)
            ->add('image_media_id', new FileManagerObject(collection: 'images'))
            ->add('doc', new MediaDocUploadObject(folder: $this->getMediaFolder()))
            ->add('video', new InputObject)
            ->addStartItem('sort', new SortObject)
            ->addStopItem('is_active', new CheckBoxObject()->setOptions(['cssClassElement' => 'col-span-12 sm:col-span-3']))
            ->addWidgets($this->getSeoAdminFields())
            ->get();
    }
}
