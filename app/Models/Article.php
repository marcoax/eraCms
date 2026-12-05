<?php

namespace App\Models;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\ArticleBuilder;
use App\eraCms\Domain\Article\ArticlePresenter;
use App\eraCms\Domain\Block\Blockable;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\SeoTools\PageMetaContent;
use App\eraCms\Tools\SharePresenter;
use App\eraCms\Tools\TitlePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\ColorPickerObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\LinkObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\VueObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ArticleFactory::class)]
#[UseEloquentBuilder(ArticleBuilder::class)]
class Article extends Model implements PageMetaContent
{
    use ArticlePresenter;
    use Blockable;
    use HasFactory;
    use HasSeoFields;
    use MaTranslatableHelperTrait;
    use Mediable;
    use SharePresenter;
    use TitlePresenter;
    use Translatable;

    protected $with = ['translations'];

    public array $cloneable_relations = ['translations'];

    public array $clone_exempt_attributes = ['slug'];

    protected $fillable = [
        'title', 'subtitle', 'abstract', 'description', 'color',
        'slug', 'sort', 'is_active', 'top_menu', 'footer_menu', 'parent_id',
        'link', 'template_id', 'ignore_slug_translation',
        'video', 'doc',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'menu_title', 'title', 'subtitle', 'slug',
        'description', 'abstract',
        'seo_title', 'seo_description', 'seo_no_index',
    ];

    public array $sluggable = ['slug' => ['field' => 'title', 'updatable' => false, 'translatable' => true]];

    /*
    |--------------------------------------------------------------------------
    |  RELATIONS
    |--------------------------------------------------------------------------
    */
    /**
     * @return BelongsTo<Domain, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'template_id', 'id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'id')->chaperone();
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
            ->add('parent_id', RelationObject::tree([
                'tree_field' => 'parent_id',
                'order_field' => 'sort',
                'model' => self::class,
                'foreign_key' => 'id',
            ]), 'parent')
            ->add('color', new ColorPickerObject)
            ->add('template_id', RelationObject::template(['required' => false]), 'template')
            ->add('menu_title', new InputObject)
            ->add('title', new InputObject(required: true))
            ->addValidation('title', ['required', 'string', 'max:255'])
            ->addStartItem('subtitle', new InputObject()->setOptions(['cssClassElement' => 'col-span-12 md:col-span-4']))
            ->addValidation('subtitle', ['nullable', 'string', 'max:255'])
            ->addStopItem('slug', new VueObject(componentName : 'clearable-input-component'))
            ->addStyle('slug', ['cssClassElement' => 'col-span-12 md:col-span-4'])
            ->add('description', new WysiwygObject)
            ->add('abstract', new WysiwygObject, 'additional')
            ->add('link', new LinkObject, 'ext_url')
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('doc', new MediaDocUploadObject(folder: $this->getMediaFolder()))
            ->add('video', new InputObject)
            ->addStartItem('top_menu', new CheckBoxObject()->setOptions(['cssClassElement' => 'col-span-12 md:col-span-2'])->toArray())
            ->addRowItem('footer_menu', new CheckBoxObject()->setOptions(['cssClassElement' => 'col-span-12 md:col-span-2'])->toArray())
            ->addStopItem('ignore_slug_translation', new CheckBoxObject()->setOptions(['cssClassElement' => 'col-span-12 md:col-span-2'])->toArray())
            ->addStartItem('sort', new SortObject)
            ->addStopItem('is_active', new CheckBoxObject()->setOptions(['cssClassElement' => 'col-span-12 md:col-span-2 justify-end'])->toArray())
            ->addWidgets($this->getSeoAdminFields())
            ->get();

    }
}
