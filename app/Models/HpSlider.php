<?php

namespace App\Models;

use App\Collection\HelperCollection;
use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\Cachable;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\HpSliderFactory;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[CollectedBy(HelperCollection::class)]
#[UseFactory(HpSliderFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class HpSlider extends Model implements ClearsCache, HasFieldSpec
{
    use Cachable;
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Mediable;
    use Translatable;

    protected $table = 'hpsliders';

    protected $fillable = ['title', 'description', 'link', 'btn_title', 'sort', 'is_active', 'image'];

    protected array $fieldspec = [];

    protected $with = ['translations'];

    private ?string $cachePrefix = null;

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title', 'description', 'link', 'btn_title',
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
            ->add('title', new InputObject(required: true))
            ->add('description', new WysiwygObject)
            ->add('link', new InputObject)
            ->addStyle('link', ['cssClassElement' => 'col-span-12 md:col-span-4'])
            ->add('btn_title', new InputObject)
            ->addStyle('btn_title', ['cssClassElement' => 'col-span-12 md:col-span-4'])
            ->add('icon', new InputObject)
            ->addStyle('icon', ['cssClassElement' => 'col-span-12 md:col-span-4'])
            ->add(key: 'image', dataType : new MediaFileUploadObject(
                folder: $this->getMediaFolder(),
                policy: MediaUploadConstraints::images(additionalExtensions: ['avif']),
            ))
            ->addStartItem('sort', new SortObject)
            ->addStopItem('is_active', new CheckBoxObject(default_value: 1))
            ->get();

    }

    protected function imageUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => ($this->image) ? era_image_url($this->image, ['w' => 1920, 'h' => 600, 'c' => 'cover', 'q' => 70]) : '',
        );
    }
}
