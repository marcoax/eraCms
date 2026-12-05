<?php

namespace App\eraCms\Tools\ValueObject\Form;

abstract class DataTypeObject
{
    private string $dataType;

    protected array $default_options = [];

    public static function fromString(string $dataType) {}

    public function __toString(): string
    {
        return $this->dataType;
    }

    public function toArray(): array
    {
        return $this->default_options;
    }

    public function toJson(): string
    {
        return json_encode($this->default_options);
    }

    public function setOptions(array $parameters): void
    {
        foreach ($parameters as $param) {
            if (is_array($param)) {
                foreach ($param as $key => $value) {
                    $this->{$key} = $value;
                }
            }
        }
    }

    public function getDefaultOptions(string $dataType): array
    {
        return (new InputObject(type: $dataType))->toArray();
    }

    public function getOptionByType() {}
}
