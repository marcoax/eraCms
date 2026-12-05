<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\Cachable;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\HasDateWindow;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\WidgetFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(WidgetFactory::class)]
class Widget extends Model implements ClearsCache, HasFieldSpec
{
    use Cachable;
    use HasDateWindow;
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Mediable;
    use Translatable;

    protected $with = ['translations'];

    public array $clone_exempt_attributes = ['code'];

    private ?string $cachePrefix = null;

    protected $fillable = [
        'type_id',
        'code',
        'title',
        'subtitle',
        'btn_title',
        'description',
        'icon',
        'image',
        'video',
        'link',
        'is_active',
        'is_one_time',
        'date_start',
        'date_end',
        'sort',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'subtitle',
        'btn_title',
        'description',
        'link',
    ];

    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()

        /*->add('type_id', [
            'type'          => 'relation',
            'model'         => 'Type',
            //'relation_name' => 'types',
            'foreign_key'   => 'id',
            'label_key'     => 'title',
            'order_field'   => 'sort',

            'required' => false,
            'hidden'   => 0,
            'display'  => 1,
            'label'    => __('admin.label.type_id'),
            'cssClass' => 'selectize',
        ];*/
            ->add('code', new InputObject(type: ($this->id && ! isSu()) ? 'readonly' : 'string'))
            ->addValidation('code', ['nullable', 'is_unique'])
            ->addStyle('code', ['cssClassElement' => 'col-span-12 md:col-span-4'])
            ->addStartItem('date_start', new DatePickerObject)
            ->addStopItem('date_end', new DatePickerObject)
            ->add('title', new InputObject(required: true))
            ->add('subtitle', new InputObject)
            ->add('btn_title', new InputObject)
            ->add('description', new WysiwygObject)
            ->add('icon', new InputObject)
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('video', new InputObject(display: false))
            ->add('link', new InputObject(extraMsg: __('admin.help.field_link')))
            ->add('is_one_time', new CheckBoxObject)
            ->add('is_active', new CheckBoxObject(default_value: 1))

            ->add('sort', new SortObject)
            ->get();

    }

    /**
     * Determine if today falls inside the widget Display Window.
     * Both bounds are optional and inclusive of the whole day.
     */
    public function inDisplayWindow(): bool
    {
        return $this->isWithinDateWindow();
    }
}
