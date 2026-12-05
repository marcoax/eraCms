<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;

class ViewComponent extends AdminFormBaseComponent
{
    protected string $viewName = '';

    protected array $viewBag = [];

    public function render($key, $value, $locale): Factory|\Illuminate\Contracts\View\View|View
    {
        $this->key = $key;
        $this->value = $value;
        $this->locale = $locale;

        return view($this->resolveViewName(), $this->viewBag());
    }

    public function resolveViewName(): string
    {
        if ($this->property['type'] == 'component') {
            return $this->viewName = 'admin.inputs.'.$this->key;
        }

        return $this->viewName = 'admin.inputs.'.$this->property['type'];
    }

    public function viewBag(): array
    {
        $this->viewBag = ['properties' => $this->property,
            'model' => $this->model,
            'key' => $this->key,
            'value' => $this->value,
            'css_class' => data_get($this->property, 'cssClassElement', ''),
            'control' => $this->controlAttributes(),
            'group' => $this->groupAttributes(),
        ];

        return $this->viewBag;
    }

    public function addItemToBag($key, $value): static
    {
        $this->viewBag[$key] = $value;

        return $this;
    }
}
