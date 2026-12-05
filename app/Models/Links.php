<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Media\ImagePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\LinksFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(LinksFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Links extends Model implements HasFieldSpec
{
    use HasFactory;
    use ImagePresenter;
    use MaTranslatableHelperTrait;
    use Translatable;

    protected $with = ['translations'];

    public array $cloneable_relations = ['translations'];

    protected $fillable = [
        'title', 'subtitle', 'image',
        'link', 'sort', 'is_active',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title', 'subtitle',
    ];

    /*
    |--------------------------------------------------------------------------
    |  RELATIONS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'title', dataType : new InputObject(required: true))
            ->add(key: 'subtitle', dataType : new InputObject)
            ->add(key: 'link', dataType : new InputObject(extraMsg: __('admin.help.field_link')), label: 'ext_url')
            ->add(key: 'sort', dataType : new SortObject)
            ->add(key: 'is_active', dataType : new CheckBoxObject)
            ->get();

    }
}
