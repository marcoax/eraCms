<?php

namespace App\eraCms\Admin\Decorators\DataFieldType;

use App\eraCms\Admin\Decorators\Contract\DataType;

abstract class BaseDataType implements DataType
{
    public array $options = [];

    public function __construct(array $options = [])
    {
        $this->options = $options;
    }

    public static function set(array $options = []): DataTypeable
    {
        return new DataTypeable($options);
    }

    public static function mergeOptions(array $default_options = [], array $options = []): array
    {

        return array_merge($default_options, $options);
    }

    public static function __callStatic($method, $arguments)
    {
        $d = new DataTypeable;

        return $d->$method($arguments[0]);
    }
}
