<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Dictionary\FormInputType;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class InputComponent extends AdminFormBaseComponent
{
    public function render($key, $value, $locale = ''): Factory|View|\Illuminate\View\View|string
    {
        return view('admin.inputs.input', ['properties' => $this->field_properties(), 'key' => $key, 'value' => $value]);
    }

    public function addCssClass(): void
    {
        $cssClass = data_get($this->property, 'cssClass', '');
        $this->field_properties['class'] = 'form-control '.$cssClass;
    }

    public function field_properties(): array
    {
        $this->addCssClass();
        $this->field_properties = [...$this->field_properties, ...$this->controlAttributes()->getAttributes()];
        $this->extra_field_properties();

        return $this->field_properties;
    }

    /**
     * @return $this
     */
    public function extra_field_properties(): static
    {
        if ($this->property->has('extra_field_properties')) {
            collect($this->property['extra_field_properties'])->each(function ($value, $key) {
                $this->add_field_property($key, $value);
            });
        }

        return $this;
    }

    /**
     * The field properties of a date or time input: the marker the date picker looks for and the flatpickr
     * options its value object declares.
     *
     * @return array<string, mixed>
     */
    public function datePickerProperties(): array
    {
        return $this->add_field_property('data-admin-date', '')
            ->add_field_property('data-config', json_encode($this->property['config']))
            ->field_properties();
    }

    public function setType(FormInputType $type): static
    {
        $this->add_field_property('type', $type->value);

        return $this;
    }
}
