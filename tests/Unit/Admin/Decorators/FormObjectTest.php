<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Tools\ValueObject\Form\ColorPickerObject;
use App\eraCms\Tools\ValueObject\Form\EmailObject;
use App\eraCms\Tools\ValueObject\Form\IdObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Tools\ValueObject\NumberStepper;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FormObjectTest extends TestCase
{
    #[Test]
    public function its_possible_add_id_filed()
    {

        $default_options = FormObjectData::IdData();

        $IdObject = new IdObject;

        $this->assertEquals($default_options, $IdObject->toArray());
    }

    #[Test]
    public function its_possible_create_input_object()
    {
        $testArray = FormObjectData::Input();

        $inputObject = new InputObject;

        $this->assertEquals($testArray, $inputObject->toArray());

    }

    #[Test]
    public function its_possible_create_text_area_object()
    {
        $testArray = FormObjectData::TextArea();

        $inputObject = new TextAreaObject(label: 'test', placeholder: 'test placeholder');

        $this->assertEquals($testArray, $inputObject->toArray());

    }

    #[Test]
    public function its_possible_create_wysiwyg_object(): void
    {
        $testArray = FormObjectData::Wysiwyg(['extraMsg' => 'extraMsg']);

        $inputObject = new WysiwygObject(extraMsg: 'extraMsg');

        $this->assertEquals($testArray, $inputObject->toArray());

    }

    #[Test]
    public function its_possible_create_number_object()
    {
        $testArray = [
            'type' => 'number',
            'required' => false,
            'hidden' => 0,
            'label' => 'test',
            'placeholder' => 'test placeholder',
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'numberStepper' => new NumberStepper(max: 100, step: 0.01),
            'cssClassElement' => 'col-span-12 md:col-span-2',
            'cssClassElementModal' => 'col-span-12 md:col-span-2',
            'validation' => [
                'nullable',
                'numeric',
            ],
        ];

        $inputObject = new NumberObject(
            label: 'test',
            placeholder: 'test placeholder',
            numberStepper: new NumberStepper(max: 100, step: 0.01)
        );

        $this->assertEquals($testArray, $inputObject->toArray());

    }

    #[Test]
    public function numeric_fields_accept_decimals_and_negative_values_and_reject_text(): void
    {
        $rules = (new NumberObject(numberStepper: new NumberStepper(step: 0.01)))->validation;

        $this->assertTrue(Validator::make(['value' => '1.25'], ['value' => $rules])->passes());
        $this->assertTrue(Validator::make(['value' => '-2'], ['value' => $rules])->passes());
        $this->assertFalse(Validator::make(['value' => 'abc'], ['value' => $rules])->passes());
    }

    #[Test]
    public function required_display_does_not_override_explicit_validation(): void
    {
        $rules = (new NumberObject(required: true))->validation;
        $customRules = (new NumberObject(required: true, validation: []))->validation;

        $this->assertTrue(Validator::make([], ['value' => $rules])->passes());
        $this->assertSame([], $customRules);
    }

    #[Test]
    public function sort_fields_accept_only_nonnegative_integers(): void
    {
        $sort = new SortObject(required: true);

        foreach (['abc', '-1', '1.25'] as $value) {
            $this->assertFalse(Validator::make(['value' => $value], ['value' => $sort->validation])->passes());
        }
        foreach (['0', '7'] as $value) {
            $this->assertTrue(Validator::make(['value' => $value], ['value' => $sort->validation])->passes());
        }
        $this->assertTrue(Validator::make([], ['value' => $sort->validation])->passes());
    }

    #[Test]
    public function its_possible_add_color_picker()
    {

        $testArray = [
            'type' => FormInputType::value(FormInputType::COLOR),
            'required' => false,
            'hidden' => 0,
            'label' => 'Color Picker',
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
        ];

        $inputObject = new ColorPickerObject;

        $this->assertEquals($testArray, $inputObject->toArray());
    }

    #[Test]
    public function its_possible_create_email_object()
    {
        $testArray = FormObjectData::EmailData(['placeholder' => 'type your email']);

        $inputObject = new EmailObject(placeholder: 'type your email');

        $this->assertEquals($testArray, $inputObject->toArray());

    }

    #[Test]
    public function its_possible_create_slug_item(): void
    {
        $testArray = FormObjectData::Input(['label' => trans('admin.label.slug')]);
        $dataType = new InputObject(type: FormInputType::STRING->value, label: trans('admin.label.slug'));

        $this->assertEquals($testArray, $dataType->toArray());
    }

    #[Test]
    public function its_possible_add_not_required_email_object()
    {
        $testArray = FormObjectData::EmailData(['required' => false, 'validation' => []]);

        $inputObject = new EmailObject(required: false, validation: []);

        $this->assertEquals($testArray, $inputObject->toArray());

    }
}
