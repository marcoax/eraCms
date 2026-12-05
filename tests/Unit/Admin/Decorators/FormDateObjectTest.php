<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Tools\ValueObject\Form\DateObject;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use App\eraCms\Tools\ValueObject\Form\DateRangeObject;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FormDateObjectTest extends TestCase
{
    #[Test]
    public function its_possible_add_date_field()
    {

        $default_options = FormObjectData::Date();

        $dateObject = new DateObject;

        $this->assertEquals($default_options, $dateObject->toArray());
    }

    #[Test]
    public function its_possible_add_date_date_picker()
    {

        $default_options = FormObjectData::Date(['cssClass' => 'datepicker']);

        $dateObject = new DatePickerObject;

        $this->assertEquals($default_options, $dateObject->toArray());

    }

    #[Test]
    public function its_possible_add_date_date_range()
    {

        $default_options = FormObjectData::DateRange(['cssClass' => 'datepicker']);

        $dateObject2 = new DateRangeObject;

        $this->assertEquals($default_options, $dateObject2->toArray());

    }
}
