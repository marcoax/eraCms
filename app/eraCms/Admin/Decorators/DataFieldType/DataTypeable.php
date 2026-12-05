<?php

namespace App\eraCms\Admin\Decorators\DataFieldType;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\TypeInputObject;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use Illuminate\Support\Traits\Tappable;

class DataTypeable
{
    use Conditionable, Macroable, Tappable;

    public function __construct(protected array $options = []) {}

    /**
     * @return $this
     */
    public function __call($method, $parameters)
    {
        if ($method == 'rowItem') {
            $method = 'row-item';
        }
        $this->options = array_merge($this->options, [$method => $parameters[0] ?? null]);

        return $this;
    }

    public function text(array $options = []): array
    {
        $this->options = BaseDataType::mergeOptions($this->options, $options);

        $default_options = new InputObject(type: TypeInputObject::fromString(FormInputType::STRING->value));

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    /**
     * @throws \Exception
     */
    public function relation(string $relation, array $options = []): array
    {
        $this->options = array_merge($this->options, $options);

        return BaseDataType::relation($relation, $this->options);
    }
}
