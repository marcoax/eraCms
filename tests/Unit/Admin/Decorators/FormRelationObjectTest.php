<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\RelationDictionary;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\Domain;
use App\Models\ProductAttributeGroupType;
use App\Models\State;
use App\Models\Tag;
use Exception;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FormRelationObjectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function its_possible_add_relation_component()
    {

        $testArray = FormObjectData::Relation(['model' => State::class]);

        $inputObject = new RelationObject(
            model: State::class,
            type: FormInputType::value(FormInputType::RELATION),
            foreign_key: 'id',
            label_key: 'title',
            label   : trans('admin.label.title'),
            display: 1,
            hidden: 0,
            required: false,
            multiple: false,
            filter: [],
            default_value: '',
            extraMsg: '',
            hint: ''
        );

        $this->assertEquals($testArray, $inputObject->toArray());

    }

    #[Test]
    public function its_possible_add_relation_from_array(): void
    {

        $testArray = FormObjectData::Relation(
            ['model' => ProductAttributeGroupType::class,
                'order_field' => 'id',
                'required' => true,
            ]);

        $inputObject = RelationObject::fromArray(
            ProductAttributeGroupType::class, [
                'order_field' => 'id',
                'required' => true,
            ]);

        $this->assertEquals($testArray, $inputObject);
    }

    /**
     * @throws Exception
     */
    #[Test]
    public function its_possible_add_relation_from_string(): void
    {

        $testArray = FormObjectData::Relation(
            ['model' => Country::class,
                'foreign_key' => 'iso_code',
                'label_key' => 'name',
                'label' => trans('admin.label.country'),
            ]);

        $inputObject = RelationObject::fromString(RelationDictionary::Country);

        $this->assertEquals($testArray, $inputObject);
    }

    /**
     * @throws Exception
     */
    #[Test]
    public function its_not_possible_add_relation_from_string_if_not_present(): void
    {

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unexpected match value');
        RelationObject::fromString(RelationDictionary::Relation);

    }

    #[Test]
    public function its_possible_add_country_relation_component(): void
    {

        $testArray = FormObjectData::Relation(
            ['model' => Country::class,
                'foreign_key' => 'iso_code',
                'label_key' => 'name',
                'label' => trans('admin.label.country'),
            ]);

        $inputObject = RelationObject::country();

        $this->assertEquals($testArray, $inputObject);

    }

    #[Test]
    public function its_possible_add_company_relation_with_custom_options(): void
    {

        $companyOptions = [
            'model' => Company::class,
            'foreign_key' => 'code',
            'label' => trans('admin.label.company'),
        ];
        $testArray = FormObjectData::Relation($companyOptions);

        $inputObject = RelationObject::company(['required' => false]);

        $this->assertEquals($testArray, $inputObject);

    }

    #[Test]
    public function its_possible_add_domain_relation(): void
    {

        $item_default_options = [
            'model' => Domain::class,
            'required' => true,
        ];
        $testArray = FormObjectData::Relation($item_default_options);

        $inputObject = RelationObject::domain();

        $this->assertEquals($testArray, $inputObject);

    }

    #[Test]
    public function its_possible_add_category_relation(): void
    {
        $item_default_options = [
            'model' => Category::class,
            'label' => trans('admin.label.category'),
        ];
        $testArray = FormObjectData::Relation($item_default_options);

        $inputObject = RelationObject::category();
        $this->assertEquals($testArray, $inputObject);
    }

    #[Test]
    public function template_item(): void
    {
        $testArray = [
            'type' => FormInputType::value(FormInputType::RELATION),
            'model' => Domain::class,
            'foreign_key' => 'id',
            'label_key' => 'title',
            'order_field' => '',
            'relation_name' => '',
            'required' => true,
            'filter' => ['domain' => 'template'],
            'label' => trans('admin.label.template'),
            'hidden' => 0,
            'display' => 1,
            'multiple' => false,
            'default_value' => '',
            'extraMsg' => '',
            'hint' => '',
        ];

        $dataType = RelationObject::template();

        $this->assertEquals($testArray, $dataType);
    }

    #[Test]
    public function its_possible_add_tag_relation(): void
    {

        $item_default_options = [
            'model' => Tag::class,
            'relation_name' => 'tags',
            'label' => 'Tags',
            'required' => true,
            'multiple' => 1,
        ];
        $testArray = FormObjectData::Relation($item_default_options);

        $inputObject = RelationObject::tags();
        $this->assertEquals($testArray, $inputObject);
    }

    #[Test]
    public function its_possible_add_locale_relation(): void
    {

        $item_default_options = [
            'model' => Domain::class,
            'foreign_key' => 'value',
            'filter' => ['domain' => 'admin_lang'],
        ];
        $testArray = FormObjectData::Relation($item_default_options);

        $inputObject = RelationObject::locale(['required' => false]);

        $this->assertEquals($testArray, $inputObject);
    }
}
