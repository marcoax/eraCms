<?php

namespace App\eraCms\Tools\ValueObject\Form;

class DataFormObject
{
    public function toArray(): array
    {
        return (array) $this;
    }

    public function setOptions(array $parameters): DataFormObject
    {
        foreach ($parameters as $param) {
            if (is_array($param)) {
                foreach ($param as $key => $value) {

                    $this->{$key} = $value;
                }
            } else {
                foreach ($parameters as $key => $value) {

                    $this->{$key} = $value;
                }
            }
        }

        return $this;
    }
}
