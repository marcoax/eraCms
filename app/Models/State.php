<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class State extends Model implements HasFieldSpec
{
    protected $fillable = ['title', 'country_id'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'country_id', dataType : RelationObject::country(['foreign_key' => 'id']))
            ->add(key: 'title', dataType : new InputObject(required: true), label: 'name')
            ->add(key: 'is_active', dataType: new CheckBoxObject)
            ->get();

    }
}
