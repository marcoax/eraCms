<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Dictionary\FormComponentType;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\GenderType;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\CodeGeneratorObject;
use App\eraCms\Tools\ValueObject\Form\DataAddress;
use App\eraCms\Tools\ValueObject\Form\DataTypeObjectBase;
use App\eraCms\Tools\ValueObject\Form\EmailObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\PasswordGeneratorObjectObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SelectObject;
use App\eraCms\Tools\ValueObject\NumberStepper;
use App\Models\Category;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DataTypeFactoryTest extends TestCase
{
    #[Test]
    public function its_possible_add_id_to_factory(): void
    {
        $testArray = [
            'id' => [
                'type' => FormInputType::value(FormInputType::INTEGER),
                'pkey' => 1,
                'required' => true,
                'label' => trans('admin.label.id'),
                'hidden' => 1,
                'display' => 0,
            ],
        ];

        $dataFactoryArray = new DataTypeFactory(fieldspec: [])->addId()->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_item_to_factory()
    {

        $testArray = ['title' => DataTypeObjectBase::fromString(FormInputType::value(FormInputType::STRING))];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])->add('title', new InputObject)->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_boolean_to_factory()
    {

        $testArray = ['is_active' => [
            'type' => FormInputType::value(FormInputType::BOOLEAN),
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.is_active'),
            'display' => 1,
            'default_value' => 0,
            'extraMsg' => '',
            'hint' => '',
        ]];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])->add('is_active', new CheckBoxObject)->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_number_item_to_factory()
    {

        $testArray = ['sort' => [
            'type' => 'number',
            'required' => false,
            'hidden' => 0,
            'label' => 'TestLabel',
            'placeholder' => 'Sort',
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
        ],
        ];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->add('sort', new NumberObject(numberStepper: new NumberStepper(max: 100, step: 0.01)), 'TestLabel')->get();

        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_email_to_factory()
    {

        $testArray = ['email' => FormObjectData::EmailData()];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])->add('email', new EmailObject)->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_int_item_to_factory()
    {

        $testArray = ['vat' => [
            'type' => 'number',
            'numberStepper' => new NumberStepper,
            'required' => false,
            'hidden' => 0,
            'label' => 'Vat %',
            'placeholder' => 'Sort',
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'cssClassElement' => 'col-span-12 md:col-span-2',
            'cssClassElementModal' => 'col-span-12 md:col-span-2',
            'validation' => [
                'nullable',
                'numeric',
            ],
        ]];

        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->add('vat', new NumberObject, label: 'Vat %')->get();

        $this->assertEquals($testArray, $dataFactoryArray);

    }

    #[Test]
    public function its_possible_add_validation_item_to_factory(): void
    {
        $testArray = ['code' => FormObjectData::Input(
            ['validation' => ['required', 'is_unique'],
                'label' => 'Code',
            ])];

        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->add(key: 'code', dataType: new InputObject)
            ->addValidation(key: 'code', validationRules: ['required', 'is_unique'])
            ->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_set_label_to_item(): void
    {
        $testArray = [
            'title' => [
                'type' => 'string',
                'required' => true,
                'hidden' => 0,
                'label' => 'TestLabel',
                'placeholder' => 'Title',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'readonly' => false,
            ],
        ];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->add('title', new InputObject(required: true), 'TestLabel')
            ->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_inherited_label_from_key(): void
    {
        $testArray = [
            'pino' => FormObjectData::Input(['label' => 'pino']),
        ];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->add('pino', new InputObject)
            ->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_start_row_item(): void
    {
        $testArray = [
            'pino' => [
                'type' => 'string',
                'required' => false,
                'hidden' => 0,
                'label' => 'pino',
                'placeholder' => 'Title',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'cssClassElement' => 'col-span-12 md:col-span-4',
                'row-item' => 'start',
                'cssClassElementModal' => 'col-span-12 md:col-span-6',
                'readonly' => false,

            ],
        ];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->addStartItem('pino', (new InputObject)->setOptions(['cssClassElement' => 'col-span-12 md:col-span-4']))
            ->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function its_possible_add_raw_to_item_factory(): void
    {
        $testArray = [
            'parent_id' => FormObjectData::Relation([
                'type' => FormInputType::value(FormInputType::RELATION),
                'model' => Category::class,
                'label' => 'Category',
            ]),
        ];

        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->addRaw('parent_id', RelationObject::category(['label' => 'Category']))
            ->get();
        $this->assertEquals($testArray, $dataFactoryArray);
    }

    #[Test]
    public function enabled_widgets_are_added_without_losing_existing_fields(): void
    {
        $fields = ['title' => ['type' => 'string']];
        $widgets = ['featured' => ['type' => 'boolean']];

        $result = (new DataTypeFactory($fields))->addWidgets($widgets, true)->get();

        $this->assertSame($fields + $widgets, $result);
    }

    #[Test]
    public function disabled_widgets_leave_existing_fields_unchanged(): void
    {
        $fields = ['title' => ['type' => 'string']];
        $widgets = ['featured' => ['type' => 'boolean']];

        $result = (new DataTypeFactory($fields))->addWidgets($widgets, false)->get();

        $this->assertSame($fields, $result);
    }

    #[Test]
    public function its_possible_add_component_item_to_factory()
    {
        $testArray['password'] = [
            'type' => 'vue_component',
            'required' => true,
            'hidden' => 0,
            'label' => 'Password',
            'display' => 1,
            'componentName' => 'generator-input-component',
            'componentData' => [
                'length' => 10,
                'unique' => false,
                'label' => 'Genera Password',
                'usePrefix' => true,
                'type' => 'password',
            ],
        ];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->addWidgetsComponent('password', new PasswordGeneratorObjectObject(FormComponentType::value(FormComponentType::VUE), [
                'length' => 10,
                'unique' => false,
                'usePrefix' => true,
            ]))->get();

        $this->assertEquals($testArray, $dataFactoryArray);

    }

    #[Test]
    public function its_possible_add_code_generator_item_to_factory()
    {
        $testArray['code'] = [
            'type' => 'vue_component',
            'required' => true,
            'hidden' => 0,
            'label' => 'Code',
            'display' => 1,
            'extraMsg' => 'you can use a prefix',
            'componentName' => 'generator-input-component',
            'componentData' => [
                'length' => 10,
                'unique' => true,
                'usePrefix' => true,
                'type' => 'number',
            ],
        ];
        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->addWidgetsComponent('code',
                new CodeGeneratorObject(FormComponentType::value(FormComponentType::VUE),
                    ['generatorType' => 'number']))->get();

        $this->assertEquals($testArray, $dataFactoryArray);

    }

    #[Test]
    public function its_possible_add_address_item_to_factory()
    {

        $testArray = ['address' => [

            'type' => 'component',
            'required' => true,
            'hidden' => 0,
            'label' => 'test',
            'display' => 1,
            'validation' => [
                'street' => ['required'],
                'number' => ['required'],
                'zip_code' => ['required'],
            ],

        ]];

        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->add(key: 'address', dataType: new DataAddress, label: 'test')->get();

        $this->assertEquals($testArray, $dataFactoryArray);

    }

    #[Test]
    public function its_possible_add_simple_select_to_factory()
    {

        $testArray = [
            'gender' => [
                'type' => 'select',
                'required' => true,
                'hidden' => 0,
                'label' => 'gender',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'select_data' => [
                    'M' => 'Male',
                    'F' => 'Female',
                    'N' => 'None',
                ],
            ],
        ];

        $dataFactoryArray = new DataTypeFactory(fieldspec: [])
            ->addWidgetsComponent(key: 'gender', dataType: new SelectObject(select_data: GenderType::toArray()))->get();
        $this->assertEquals($testArray, $dataFactoryArray);

    }

    #[Test]
    public function its_possible_add_style_to_item_to_factory(): void
    {

        $testArray = ['title' => FormObjectData::Input()];
        $testArray['title']['cssClassElement'] = 'col-span-12 md:col-span-4';
        $testArray['title']['cssClassElementModal'] = 'col-span-12 md:col-span-4';
        $dataFactoryArray = (
            new DataTypeFactory(fieldspec: [])
                ->add('title', new InputObject)
                ->addStyle(key: 'title', cssClasses: ['cssClassElement' => 'col-span-12 md:col-span-4', 'cssClassElementModal' => 'col-span-12 md:col-span-4'])
                ->get());

        $this->assertEquals($testArray, $dataFactoryArray);
    }
}
