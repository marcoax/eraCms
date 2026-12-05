<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Builders\MediaBuilder;
use App\eraCms\Domain\Media\MediaPresenter;
use App\eraCms\Tools\StringHelper;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[UseFactory(MediaFactory::class)]
#[UseEloquentBuilder(MediaBuilder::class)]
class Media extends Model implements HasFieldSpec
{
    use HasFactory;
    use MaTranslatableHelperTrait;
    use MediaPresenter;
    use Translatable;

    /**
     * Every table that can hold a Cover Image reference, and the column that holds it.
     *
     * Kept explicit because it cannot be derived: `Mediable` is used by fourteen models
     * and only two of them have the column. `MediaReferenceIntegrityTest` reads the
     * schema and fails if a table gains a reference without being listed here.
     *
     * @var array<string, string>
     */
    public const array COVER_IMAGE_REFERENCES = [
        'news' => 'image_media_id',
        'examples' => 'image_media_id',
        'example_translations' => 'image_media_id',
    ];

    protected $table = 'media';

    protected $fillable = [
        'title', 'description',
        'lang',
        'sort', 'media_category_id',
        'is_active',
    ];

    protected $with = ['translations', 'media_category'];

    public array $translatedAttributes = ['title', 'alt', 'description'];

    protected array $fieldspec = [];

    /**
     * The content this media is attached to, or null when it lives in the Media Library.
     *
     * The morph columns are passed explicitly. Deriving them from the relation name
     * would look for `owner_type` and `owner_id`; naming the relation after the columns
     * instead would make eager loading store the result under `model`, and reading
     * `$media->owner` would silently return null.
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'model_type', 'model_id');
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function media_category(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'media_category_id', 'id');
    }

    /*
    |--------------------------------------------------------------------------
    |  RELATIONS
    |--------------------------------------------------------------------------
    */
    public function locales(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'locale', 'value');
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
            ->add('file_name', new InputObject(type: FormInputType::READONLY->value))
            ->add('media_category_id', RelationObject::domain([
                'filter' => ['domain' => 'imagetype'],
                'label' => 'Media Category',
                'required' => false,
            ]), 'Media Category')
            ->add('lang', RelationObject::locale(['required' => false]), 'locale')
            ->add('title', new InputObject(required: true))
            ->add('alt', new InputObject)
            ->add('description', (new TextAreaObject)->setOptions(['cssClass' => 'small_area']))
            ->add('sort', new SortObject)
            ->add('is_active', new CheckBoxObject)
            ->get();

    }

    public function url(): ?string
    {
        return match ($this->collection_name) {
            'images' => ma_get_image_from_repository($this->file_name),
            'docs' => ma_get_doc_from_repository($this->file_name),
            default => null,
        };
    }

    public function path(): ?string
    {
        return match ($this->collection_name) {
            'images' => ma_get_image_path_from_repository($this->file_name),
            'docs' => ma_get_doc_path_from_repository($this->file_name),
            default => null,
        };
    }

    public function getFileSize(): string
    {
        return StringHelper::humanReadableFileSize($this->size);
    }

    /**
     * A media may be deleted only while no content uses it as its Cover Image.
     *
     * The reference is many-to-one, so deleting one that is in use takes the cover away
     * from every content pointing at it. The foreign keys degrade that to a null instead
     * of a dangling pointer, they do not prevent it.
     *
     * A table the generator has declared but whose migration has not run yet holds no
     * reference, so it is skipped.
     */
    public function canBeDeleted(): bool
    {
        foreach (self::COVER_IMAGE_REFERENCES as $table => $column) {
            if (Schema::hasTable($table) && DB::table($table)->where($column, $this->getKey())->exists()) {
                return false;
            }
        }

        return true;
    }
}
