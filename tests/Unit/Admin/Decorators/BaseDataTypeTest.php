<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use App\eraCms\Tools\ValueObject\Form\TypeInputObject;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BaseDataTypeTest extends TestCase
{
    #[Test]
    public function text_area_item(): void
    {
        $testArray = [
            'type' => FormInputType::value(FormInputType::TEXT),
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.description'),
            'placeholder' => trans('admin.label.description'),
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'cssClassElement' => '',
            'cssClassElementModal' => '',
            'cssClass' => '',
        ];

        $dataType = new TextAreaObject;
        $this->assertEquals($testArray, $dataType->toArray());
    }

    #[Test]
    public function text_area_required_item(): void
    {
        $testArray = [
            'type' => FormInputType::value(FormInputType::TEXT),
            'required' => true,
            'hidden' => 0,
            'label' => trans('admin.label.description'),
            'placeholder' => trans('admin.label.description'),
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'cssClassElement' => '',
            'cssClassElementModal' => '',
            'cssClass' => '',
        ];

        $dataType = new TextAreaObject(required: true);
        $this->assertEquals($testArray, $dataType->toArray());
    }

    #[Test]
    public function it_possible_to_hidden_item_with_default_value(): void
    {
        $testArray = FormObjectData::Input(['default_value' => 3, 'hidden' => 1, 'type' => 'hidden']);

        $dataType = new InputObject(type: TypeInputObject::fromString(FormInputType::HIDDEN->value), default_value: 3);

        $this->assertEquals($testArray, $dataType->toArray());
    }

    #[Test]
    public function it_possible_add_boolean_to_form_object(): void
    {
        $testArray = [
            'type' => FormInputType::value(FormInputType::BOOLEAN),
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.is_active'),
            'display' => 1,
            'default_value' => 0,
            'extraMsg' => '',
            'hint' => '',
        ];

        $dataType = new CheckBoxObject(label: trans('admin.label.is_active'));

        $this->assertEquals($testArray, $dataType->toArray());
    }

    #[Test]
    public function it_possible_customize_boolean(): void
    {
        $testArray = [
            'type' => FormInputType::value(FormInputType::BOOLEAN),
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.is_active'),
            'display' => 1,
            'default_value' => 1,
            'extraMsg' => '',
            'hint' => '',
        ];

        $dataType = new CheckBoxObject(label: trans('admin.label.is_active'), default_value: 1);
        $this->assertEquals($testArray, $dataType->toArray());
    }
}
