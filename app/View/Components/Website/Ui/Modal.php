<?php

namespace App\View\Components\Website\Ui;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class Modal extends Component
{
    public $model;

    public string $session_tag = '';

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($model)
    {
        $this->model = $model;
        $this->session_tag = $this->getSessionTag();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string|\Closure
    {
        return view($this->resolveViewName());
    }

    public function show(): bool
    {
        if (! $this->model->is_active) {
            return false;
        }
        if (! $this->model->inDisplayWindow()) {
            return false;
        }
        if (! $this->model->is_one_time) {
            request()->session()->forget($this->session_tag);

            return true;
        }
        if (request()->session()->has($this->session_tag)) {
            return false;
        }
        session([$this->session_tag => true]);

        return true;
    }

    public function getModalId(): string
    {
        return Str::camel($this->model->code);
    }

    private function resolveViewName(): string
    {
        $modal_template = $this->model->code;
        if (view()->exists('components.website.ui.'.$modal_template)) {
            return 'components.website.ui.'.$modal_template;
        } else {
            return 'components.website.ui.modal';
        }
    }

    private function getSessionTag(): string
    {
        return config('app.name').'_'.$this->model->code;
    }
}
