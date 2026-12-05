<?php

namespace App\Models;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\eraCms\Builders\LocationBuilder;
use App\eraCms\Domain\Location\LocationPresenter;
use App\eraCms\Domain\Location\MapLocationPresenter;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\SeoTools\PageMetaContent;
use App\eraCms\Tools\Cachable;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\DataAddress;
use App\eraCms\Tools\ValueObject\Form\GeoLocation;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[UseFactory(LocationFactory::class)]
#[UseEloquentBuilder(LocationBuilder::class)]
class Location extends Model implements ClearsCache, PageMetaContent
{
    use Cachable;
    use HasFactory;
    use HasSeoFields;
    use LocationPresenter;
    use MapLocationPresenter;
    use MaTranslatableHelperTrait;
    use Mediable;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = [
        'parent_id',
        'title',
        'subtitle',
        'description',
        'info',
        'full_address',
        'street',
        'number',
        'zip_code',
        'city',
        'province',
        'country_code',
        'phone',
        'mobile',
        'email',
        'vat',
        'slug',
        'doc',
        'link',
        'lat',
        'lng',
        'sort',
        'is_active',
    ];

    private ?string $cachePrefix = null;

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'subtitle', 'slug',
        'description', 'info',
        'seo_title', 'seo_description', 'seo_no_index',
    ];

    public array $sluggable = [
        'slug' => ['field' => 'title', 'updatable' => true, 'translatable' => 1],
    ];

    protected array $spatialFields = [
        'lng',
        'lat',
    ];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function parents(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id', 'id');
    }

    public function countries(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model');
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function gallery(): MorphMany
    {
        return $this->media()->where('collection_name', 'images');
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
            ->add('parent_id', RelationObject::parent([
                'model' => self::class,
                'order_field' => 'sort',
                'required' => false,
                'hidden' => 1,
                'cssClass' => 'selectize',
            ]), 'parent')
            ->add('title', new InputObject(required: true))
            ->add('subtitle', new InputObject)
            ->add('slug', new InputObject)
            ->add('description', new WysiwygObject(required: true))
            ->add('info', new WysiwygObject)
            ->add('image', new MediaUploadObject)
            ->add('doc', new MediaDocUploadObject(folder: $this->getMediaFolder()))
            ->add('full_address', new InputObject(required: true))
            ->add('address', new DataAddress)
            ->add('country_code', RelationObject::country(['cssClass' => 'selectize']), 'country')
            ->add('phone', new InputObject(required: true))
            ->add('mobile', new InputObject(required: true))
            ->add('email', new InputObject(required: true))
            ->add('vat', new InputObject)
            ->add('link', new InputObject)
            ->add(key: 'geo_location', dataType: new GeoLocation, label: 'lng')
            ->addStartItem('sort', new SortObject)
            ->addStopItem('is_active', new CheckBoxObject)
            ->addWidgets($this->getSeoAdminFields())
            ->get();

    }
}
