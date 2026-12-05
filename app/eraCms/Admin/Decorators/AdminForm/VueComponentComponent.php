<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

class VueComponentComponent extends AdminFormBaseComponent
{
    protected string $active = 'active';

    protected string $component_name = '';

    public function render($key, $value): string
    {
        return $this->composeComponent($value, $key);
    }

    public function composeComponent($value, $key): string
    {
        $data = $this->getProperty()->get('componentData');
        $componentName = $this->getComponentName();
        $valueAttribute = match ($componentName) {
            'clearable-input-component', 'copyable-input-component', 'generator-input-component' => 'input-text',
            default => 'input_text',
        };

        return '<'.$componentName.'
                  name="'.$key.'"
                  '.$this->controlAttributes().'
                  '.$valueAttribute.'="'.e($value)."\"
                  v-bind:data='".json_encode($data)."'
                 >
                </".$componentName.'>';
    }

    public function getComponentName(): string
    {
        return $this->component_name = $this->getProperty()->get('component-name') ?? $this->getProperty()->get('componentName');
    }

    public function getComponentProperties(): string
    {
        return ($this->getProperty()->get('componentData')) ? $this->getAttributes($this->getProperty()->get('componentData')) : '';
    }
}
