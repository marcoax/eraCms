<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Dictionary\FormComponentType;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Domain\Article\ArticlePresenter;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\DatePresenter;
use App\eraCms\Tools\TitlePresenter;
use App\eraCms\Tools\ValueObject\DataCropper;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\CodeGeneratorObject;
use App\eraCms\Tools\ValueObject\Form\ColorPickerObject;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use App\eraCms\Tools\ValueObject\Form\DateRangeObject;
use App\eraCms\Tools\ValueObject\Form\FileManagerObject;
use App\eraCms\Tools\ValueObject\Form\GeoMap;
use App\eraCms\Tools\ValueObject\Form\ImageCropperObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\PasswordGeneratorObjectObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use App\eraCms\Tools\ValueObject\Form\TimePickerObject;
use App\eraCms\Tools\ValueObject\Form\VueObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\ExampleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $date
 * @property Carbon|null $date_start
 * @property Carbon|null $date_end
 * @property string|null $time
 * @property string|null $lat
 * @property string|null $lng
 */
#[UseFactory(ExampleFactory::class)]
class Example extends Model implements HasFieldSpec
{
    use ArticlePresenter;
    use DatePresenter;
    use HasFactory;
    use HasSeoFields;
    use MaTranslatableHelperTrait;
    use Mediable;
    use TitlePresenter;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = [
        'title',
        'description',
        'description_2',
        'slug',
        'doc',
        'color',
        'date',
        'date_start',
        'date_end',
        'time',
        'lat',
        'lng',
        'sort',
        'is_active',
        'article_id',
        'article_2_id',
        'article_3_id',
        'status_id',
        'image_media_id',
    ];

    protected array $fieldspec = [];

    /**
     * @return array{date: 'date', date_start: 'date', date_end: 'date'}
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'date_start' => 'date',
            'date_end' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */

    public array $translatedAttributes = [
        'title',
        'slug',
        'description',
        'description_2',
        'image_media_id',
        'seo_title',
        'seo_description',
        'seo_no_index',
    ];

    public array $sluggable = ['slug' => ['field' => 'title', 'updatable' => false, 'translatable' => true]];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id', 'id');
    }

    public function article_2(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_2_id', 'id');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'example_article', 'example_id', 'article_id');
    }

    public function saveArticles($values): void
    {
        if (! empty($values)) {
            $this->articles()->sync($values);
        } else {
            $this->articles()->detach();
        }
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
            ->add('article_id', RelationObject::article(['order_field' => 'title']), 'Relation with another model')
            ->add('article_2_id', RelationObject::article([
                'required' => true,
                'cssClass' => 'selectize',
            ]), 'Relation with another model and selectize')
            ->add('article_3_id', RelationObject::tree([
                'tree_field' => 'parent_id',
                'order_field' => 'sort',
            ]), 'Relation tree with another model')
            ->add('title', new VueObject(
                componentName: 'copyable-input-component',
                required: true, validation: ['required', 'field_locale'],
            ), 'Text')
            ->add(key: 'date', dataType: new DatePickerObject(hint: 'Data Picker sample'), label: 'Date picker')
            ->add('date_range', new DateRangeObject, 'date_start')
            ->add(key: 'time', dataType: new TimePickerObject(hint: 'Time picker sample, HH:mm'), label: 'Time picker')
            ->add('slug', new VueObject(componentName : 'clearable-input-component'))
            // The demo `code` is not a column of the examples table, so there is nothing to keep unique.
            ->add('code', (new CodeGeneratorObject(FormComponentType::value(FormComponentType::VUE), ['unique' => false]))->toArray())
            ->add('password', PasswordGeneratorObjectObject::fromString(FormComponentType::value(FormComponentType::VUE)))
            ->add('description', new TextAreaObject, 'Textarea')
            ->add('description_2', new WysiwygObject, 'Textarea WYSIWYG')
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add(
                key: 'image_crop',
                dataType: (new ImageCropperObject)->cropper(new DataCropper),
                label: 'File upload with client-side crop'
            )
            ->add('doc', new MediaDocUploadObject(folder: $this->getMediaFolder()))
            ->add('color', new ColorPickerObject)
            ->add('image_media_id', new FileManagerObject, 'Image File Manager')
            ->add('map', new GeoMap)
            ->add('sort', new SortObject(required: true), 'position')
            ->add('file_name', new InputObject(type: FormInputType::READONLY->value))
            ->add('example_articles', [
                'type' => 'relation_checkboxes',
                'model' => Article::class,
                'relation_name' => 'articles',
                'foreign_key' => 'id',
                'label_key' => 'title',
                'label' => 'CheckBoxes Multiple relation',
                'required' => false,
                'display' => 1,
                'hidden' => 0,
                'multiple' => 1,
                'relationSaveMethod' => 'saveArticles',
                'order_raw' => 'FIELD(id, %s)',
                'context' => 'check_boxes',
            ])
            ->add('is_active', (new CheckBoxObject)->setOptions(['context' => 'check_boxes']), 'Boolean')
            ->addWidgets($this->getSeoAdminFields())
            ->get();

    }
}
