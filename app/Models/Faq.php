<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(FaqFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Faq extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasSeoFields;
    use MaTranslatableHelperTrait;
    use Mediable;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = [
        'title',
        'description',
        'image',
        'sort',
        'is_active',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'description',
        'seo_title', 'seo_description', 'seo_no_index',
    ];

    public array $sluggable = [
        'slug' => ['field' => 'title', 'updatable' => false, 'translatable' => 1],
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
            ->add(key: 'title', dataType : new InputObject(required: true), label: 'title')
            ->add(key: 'description', dataType : new WysiwygObject(required: true))
            ->add(key: 'image', dataType : new MediaFileUploadObject(folder: $this->getMediaFolder()))
            ->add(key: 'sort', dataType : new SortObject)
            ->add(key: 'is_active', dataType : new CheckBoxObject(default_value: 1))
            ->addWidgets($this->getSeoAdminFields())
            ->get();
    }
}
