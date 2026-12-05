<?php

namespace App\eraCms\Admin\Decorators\Contract;

interface DataType
{
    public function __construct(array $options = []);

    public static function make();
}
