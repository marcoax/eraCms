<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\View\ComponentAttributeBag;

class AdminFormBaseComponent
{
    protected array $field_properties = [];

    /** @var Collection<string, mixed> */
    protected Collection $property;

    protected $html;

    protected $modelName;

    protected $attributes;

    protected mixed $selected;

    protected ?Model $model;

    protected string $key;

    protected mixed $value;

    protected string $locale;

    /**
     * @param  array<string, mixed>|Collection<string, mixed>  $property
     */
    public function __construct(array|Collection $property, ?Model $model = null)
    {
        $this->property = collect($property);
        $this->model = $model;
    }

    public function getProperty(): mixed
    {
        return $this->property;
    }

    public function getAttributes($options): string
    {
        foreach ($options as $name => $value) {
            if (is_bool($value)) {
                if ($value) {
                    $this->attributes .= $name.' ';
                }
            } else {
                $this->attributes .= sprintf('%s="%s"', $name, $value);
            }
        }

        return $this->attributes;
    }

    /**
     * @return $this
     */
    public function add_field_property($properties, $value): static
    {
        $this->field_properties[$properties] = $value;

        return $this;
    }

    public function controlAttributes(): ComponentAttributeBag
    {
        return new ComponentAttributeBag(array_filter([
            'id' => data_get($this->property, 'field_id'),
            'aria-required' => data_get($this->property, 'required') ? 'true' : null,
            'aria-describedby' => data_get($this->property, 'help_id'),
        ]));
    }

    /**
     * The attributes of a field made of several controls, or of one that script
     * replaces: it is named by the field's label instead of pointed at by it.
     */
    public function groupAttributes(string $role = 'group'): ComponentAttributeBag
    {
        if (! data_get($this->property, 'label_id')) {
            return new ComponentAttributeBag;
        }

        return new ComponentAttributeBag(array_filter([
            'role' => $role,
            'aria-labelledby' => data_get($this->property, 'label_id'),
            'aria-required' => $role === 'radiogroup' && data_get($this->property, 'required') ? 'true' : null,
            'aria-describedby' => data_get($this->property, 'help_id'),
        ]));
    }
}
