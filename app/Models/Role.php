<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(RoleFactory::class)]
class Role extends Model implements HasFieldSpec
{
    use HasFactory;

    protected $fillable = ['name', 'display_name', 'description', 'level'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->addStartItem(key: 'name', dataType: new InputObject(required: true))
            ->addValidation(key: 'name', validationRules: ['required', 'is_unique'])
            ->addStopItem(key: 'display_name', dataType: new InputObject(required: true))
            ->add(key: 'description', dataType: new TextAreaObject)
            ->add(key: 'level', dataType: new NumberObject)
            ->addValidation(key: 'level', validationRules: ['required', 'numeric'])
            ->get();

    }
}
