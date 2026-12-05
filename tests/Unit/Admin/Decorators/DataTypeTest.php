<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Tools\ValueObject\DataCropper;
use App\eraCms\Tools\ValueObject\Form\DataAddress;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DataTypeTest extends TestCase
{
    #[Test]
    public function its_possible_config_data_cropper()
    {
        $testArray = [
            'width' => 100,
            'height' => 100,
            'ratio' => 1,
            'fill' => '#ffffff',
            'extension' => 'jpg',
        ];

        $cropper = new DataCropper([
            'width' => 100,
            'height' => 100,
        ]);
        $this->assertEquals($testArray, (array) $cropper);

    }

    #[Test]
    public function its_possible_config_address_component()
    {
        $testArray = [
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
        ];

        $address = new DataAddress(label: 'test');

        $this->assertEquals($testArray, (array) $address);

    }
}
