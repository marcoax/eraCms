<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\SocialBuilder;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Domain\Social\SocialPresenter;
use App\eraCms\Tools\Cachable;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use Database\Factories\SocialFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(SocialFactory::class)]
#[UseEloquentBuilder(SocialBuilder::class)]
class Social extends Model implements ClearsCache, HasFieldSpec
{
    use Cachable;
    use HasFactory;
    use Mediable;
    use SocialPresenter;

    protected $table = 'socials';

    protected $fillable = ['title', 'description', 'link', 'icon', 'sort', 'is_active', 'image'];

    protected array $fieldspec = [];

    /**
     * Icon names only, optionally two of them comma separated for the stacked
     * icon that `<x-ui.icon>` builds. The component escapes the name, so this
     * keeps the value a valid icon rather than a safe one.
     */
    private const ICON_PATTERN = '/^[a-z0-9]+(?:[-_][a-z0-9]+)*(?:,[a-z0-9]+(?:[-_][a-z0-9]+)*)?$/';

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
            ->add('icon', new InputObject(required: true), 'Font-Awesome class ')
            ->add('link', new InputObject(required: true), 'Social link')
            ->add('image', new MediaFileUploadObject(folder: 'social'))
            ->add('description', new TextAreaObject(display: 0))
            ->add('sort', new SortObject)
            ->add('is_active', new CheckBoxObject)
            ->addValidation('icon', ['required', 'string', 'max:64', 'regex:'.self::ICON_PATTERN])
            ->get();

    }
}
