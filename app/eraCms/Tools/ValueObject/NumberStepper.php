<?php

namespace App\eraCms\Tools\ValueObject;

class NumberStepper
{
    public int|float $min;

    public int|float|null $max = null;

    public int|float $step = 1;

    public function __construct(
        int|float $min = 0,
        int|float|null $max = null,
        int|float $step = 1,
    ) {

        $this->min = $min;
        $this->max = $max;
        $this->step = $step;
    }
}
