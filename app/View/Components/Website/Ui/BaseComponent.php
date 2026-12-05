<?php

namespace App\View\Components\Website\Ui;

use App\View\Components\Support\HandlesValidationErrors;
use Illuminate\Support\Str;
use Illuminate\View\Component;

abstract class BaseComponent extends Component
{
    use HandlesValidationErrors;

    public function render()
    {
        $alias = Str::kebab(class_basename($this));
        $config = "components.website.ui.{$alias}";

        return view($config);
    }

    protected function viewExist($viewPath): bool
    {
        return view()->exists($viewPath);
    }
}
