<?php

namespace App\eraCms\Admin\Helpers;

use App\eraCms\Admin\Decorators\AdminForm\AdminFormBaseComponent;
use App\eraCms\Admin\Decorators\AdminForm\InputComponent;
use App\eraCms\Admin\Decorators\AdminForm\ViewComponent;
use App\eraCms\Admin\Dictionary\FormInputType;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\View\View;

trait AdminFormResolverComponentTrait
{
    /**
     * The one place a field's renderer is chosen: a hidden field, a dedicated
     * component class, a relation select, an `admin.inputs` view, or the static
     * select. The renderer receives the field spec entry and the model it needs;
     * nothing is read from the form that holds the field.
     *
     * @param  array<string, mixed>  $property
     * @return bool|Factory|View|string
     */
    public function renderComponent(array $property, ?Model $model, string $key, mixed $value, string $locale = '')
    {
        if (data_get($property, 'hidden') && $property['type'] != 'relation') {
            return new InputComponent($property, $model)->setType(FormInputType::HIDDEN)->render($key, $value, $locale);
        }

        if ($this->hasComponent($property['type'], $key)) {
            return $this->makeComponent($property, $model, $key, $value, $locale);
        }

        if ($property['type'] == 'select' && is_array($property['select_data'])) {
            return view('admin.inputs.static_select', [
                'key' => $key,
                'options' => $property['select_data'],
                'selected' => $value ?: '',
                'control' => new AdminFormBaseComponent($property)->controlAttributes(),
            ]);
        }

        return false;
    }

    public function hasComponent($type, $key): bool
    {
        if ($this->componentHasView($type, $key)) {
            return true;
        }
        if ($this->componentClassExist($type)) {
            return true;
        }
        if ($this->relationComponentClassExist($type)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $property
     * @return bool|Factory|View
     */
    public function makeComponent(array $property, ?Model $model, string $key, mixed $value, string $locale = '')
    {
        if ($this->componentClassExist($property['type'])) {

            $componentClassName = $this->resolveComponentClassNamespace($property['type']);

            return new $componentClassName($property, $model)->render($key, $value, $locale);
        }

        if ($this->relationComponentClassExist($property['type'])) {
            $componentClassName = $this->resolveRelationComponentClassNamespace($property['type']);

            return new $componentClassName($property, $model)->render($key, $value);
        }

        if ($this->componentHasView($property['type'], $key)) {
            return new ViewComponent($property, $model)->render($key, $value, $locale);
        }

        return false;
    }

    public function resolveComponentClassNamespace($type): string
    {
        return 'App\\eraCms\\Admin\\Decorators\\AdminForm\\'.ucfirst(Str::camel($type)).'Component';
    }

    public function resolveRelationComponentClassNamespace($type): string
    {
        return 'App\eraCms\Admin\Decorators\AdminForm\\'.ucfirst(Str::camel($type)).'SelectComponent';
    }

    public function componentClassExist($type): bool
    {
        return class_exists($this->resolveComponentClassNamespace($type));
    }

    public function relationComponentClassExist($type): bool
    {
        return class_exists($this->resolveRelationComponentClassNamespace($type));
    }

    public function componentHasView($type, $key): bool
    {
        if (view()->exists('admin.inputs.'.$type)) {
            return true;
        }
        if (view()->exists('admin.inputs.'.$key)) {
            return true;
        }

        return false;
    }
}
