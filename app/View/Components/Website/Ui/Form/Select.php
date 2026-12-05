<?php

namespace App\View\Components\Website\Ui\Form;

use App\View\Components\Website\Ui\BaseComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Select extends BaseComponent
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    /**
     * Input constructor.
     *
     * @param  mixed|null  $selectedKey
     */
    public function __construct(
        public string $for,
        public ?Collection $options = null,
        public mixed $selectedKey = '',
        public string $model = '',
        public bool $enableError = true,
        public string $placeholder = '',
        public ?string $sort = null
    ) {
        $this->getOptions();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.website.ui.form.select');
    }

    public function getOptions()
    {
        if ($this->model) {
            $class = getModelFromString($this->model);
            $model = new $class;
            $query = $model::query();
            $this->options = $query
                ->list()
                ->get()
                ->when($this->sort, fn ($collection) => $collection->sortBy($this->sort));
        }
    }
}
