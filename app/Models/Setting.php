<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Tools\Cachable;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model implements ClearsCache, HasFieldSpec
{
    use Cachable;
    use HasFactory;

    protected $fillable = ['value', 'key', 'domain', 'description'];

    protected array $fieldspec = [];

    public array $clone_exempt_attributes = ['key'];

    private ?string $cachePrefix = null;

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */

    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'domain', dataType : new InputObject(required: true))
            ->addValidation(key: 'domain', validationRules: ['required'])
            ->add(key: 'key', dataType : new InputObject(required: true))
            ->addValidation(key: 'key', validationRules: ['is_unique'])
            ->add(key: 'value', dataType : new InputObject(required: true))
            ->add(key: 'description', dataType : new TextAreaObject)
            ->get();
    }
}
