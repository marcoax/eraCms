<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Media\ImagePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(TeamFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Team extends Model implements HasFieldSpec
{
    use HasFactory;
    use ImagePresenter;

    protected $fillable = [
        'name',
        'role',
        'description',
        'image',
        'sort',
        'is_active',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add('name', new InputObject(required: true))
            ->add('role', new InputObject(required: true))
            ->add('description', new WysiwygObject)
            ->add('image', new MediaUploadObject(folder: $this->getMediaFolder()))
            ->add('sort', new SortObject)
            ->add('is_active', new CheckBoxObject)
            ->get();
    }
}
