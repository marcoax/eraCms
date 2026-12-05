<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Tools\Cachable;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\MetricFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(MetricFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Metric extends Model implements ClearsCache, HasFieldSpec
{
    use Cachable;
    use HasFactory;
    use MaTranslatableHelperTrait;
    use Translatable;

    protected $with = ['translations'];

    protected $fillable = [
        'title',
        'value',
        'unit',
        'sort',
        'is_active',
    ];

    protected array $fieldspec = [];

    public array $clone_exempt_attributes = ['title'];

    private ?string $cachePrefix = null;

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = ['title'];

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
            ->add(key: 'title', dataType: new InputObject(required: true))
            ->add(key: 'value', dataType: new NumberObject(required: true)->setOptions(['cssClassElementModal' => 'col-span-12 md:col-span-4']))
            ->add(key: 'unit', dataType: new InputObject()->setOptions(['cssClassElementModal' => 'col-span-12 md:col-span-4']))
            ->add(key: 'sort', dataType: new SortObject()->setOptions(['cssClassElementModal' => 'col-span-12 md:col-span-4']))
            ->add(key: 'is_active', dataType: new CheckBoxObject)
            ->get();

    }
}
