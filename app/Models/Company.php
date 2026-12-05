<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Media\UploadedFilePresenter;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(CompanyFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class Company extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasUuids;
    use UploadedFilePresenter;

    protected $fillable = ['title', 'country_code', 'code',  'is_active', 'logo', 'min_order_amount'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'company_code', 'code');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'iso_code');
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
            ->add('title', new InputObject(required: true))
            ->add(key: 'logo', dataType : new MediaFileUploadObject(folder: 'company'))
            ->add('code', new InputObject(required: false, placeholder: 'Code'))
            ->addValidation('code', ['nullable', 'is_unique'])
            ->add('country_code', RelationObject::country(), 'country')
            ->add('is_active', (new CheckBoxObject)->setOptions(['extraParams' => true]))
            ->get();

    }
}
