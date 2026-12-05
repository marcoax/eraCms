<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\CourseBuilder;
use App\eraCms\Domain\Course\CoursePresenter;
use App\eraCms\Domain\Media\ImagePresenter;
use App\eraCms\Tools\DatePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\DateRangeObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\LinkObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $date_start
 * @property Carbon|null $date_end
 */
#[UseFactory(CourseFactory::class)]
#[UseEloquentBuilder(CourseBuilder::class)]
class Course extends Model implements HasFieldSpec
{
    use CoursePresenter;
    use DatePresenter;
    use HasFactory;
    use ImagePresenter;

    protected $fillable = [
        'category_id',
        'title',
        'date_start',
        'date_end',
        'duration',
        'timetable',
        'subtitle',
        'location',
        'description',
        'link',
        'image',
        'is_active',
    ];

    protected array $fieldspec = [];

    protected function casts(): array
    {
        return [
            'date_start' => 'date',
            'date_end' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add('category_id', RelationObject::category(['required' => true]), 'category')
            ->add('title', new InputObject(required: true))
            ->add('subtitle', new InputObject)
            ->add('date_range', new DateRangeObject, 'date_start')
            ->addStartItem('duration', new InputObject)
            ->addStopItem('timetable', new InputObject)
            ->add('location', new InputObject)
            ->add('link', new LinkObject(hidden: 1))
            ->add('description', new WysiwygObject)
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('is_active', (new CheckBoxObject)->setOptions(['default_value' => 1]))
            ->get();
    }
}
