<?php

namespace App\eraCms\Admin\Contracts;

interface HasFieldSpec
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function getFieldSpec(): array;
}
