<?php

namespace App\eraCms\Tools\ValueObject\Form;

class CodeGeneratorObject extends DataTypeObject
{
    protected int $length = 10;

    protected bool $unique = true;

    protected bool $usePrefix = true;

    private string $dataType;

    protected array $default_options = [];

    protected string $generatorType = 'string';

    public function __construct(string $dataType, ...$parameters)
    {
        $this->dataType = $dataType;
        $this->setOptions($parameters);
        $this->default_options = [
            'type' => $this->dataType,
            'required' => true,
            'hidden' => 0,
            'label' => 'Code',
            'display' => 1,
            'extraMsg' => 'you can use a prefix',
            'componentName' => 'generator-input-component',
            'componentData' => [
                'length' => $this->length,
                'unique' => $this->unique,
                'usePrefix' => $this->usePrefix,
                'type' => $this->generatorType,
            ],
        ];
    }

    public function __toString(): string
    {
        return $this->dataType;
    }

    public static function fromString(string $dataType): array
    {
        $objDataTypeObject = new self($dataType);

        return $objDataTypeObject->toArray();
    }
}
