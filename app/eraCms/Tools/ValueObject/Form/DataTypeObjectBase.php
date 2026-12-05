<?php

namespace App\eraCms\Tools\ValueObject\Form;

class DataTypeObjectBase extends DataTypeObject
{
    private string $dataType;

    protected array $default_options = [];

    public function __construct(string $dataType)
    {
        $this->dataType = $dataType;
        $this->default_options = $this->getDefaultOptions(dataType: $this->dataType);
    }

    public static function fromString(string $dataType)
    {
        $objDataTypeObject = new self($dataType);

        return $objDataTypeObject->toArray();
    }

    public function __toString(): string
    {
        return $this->dataType;
    }
}
