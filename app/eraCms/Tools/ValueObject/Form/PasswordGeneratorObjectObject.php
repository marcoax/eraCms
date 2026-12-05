<?php

namespace App\eraCms\Tools\ValueObject\Form;

class PasswordGeneratorObjectObject extends GeneratorObject
{
    private string $dataType;

    protected int $length = 15;

    protected bool $unique = false;

    public function __construct(string $dataType, ...$parameters)
    {

        $this->dataType = $dataType;
        $this->setOptions($parameters);
        $this->default_options = [
            'type' => $this->dataType,
            'required' => true,
            'hidden' => 0,
            'label' => 'Password',
            'display' => 1,
            'componentName' => 'generator-input-component',
            'componentData' => [
                'length' => $this->length,
                'unique' => $this->unique,
                'label' => 'Genera Password',
                'usePrefix' => $this->usePrefix,
                'type' => 'password',
            ],
        ];
    }

    public function __toString(): string
    {
        return $this->dataType;
    }

    public static function fromString(string $dataType)
    {
        $objDataTypeObject = new self($dataType);

        return $objDataTypeObject->toArray();
    }
}
