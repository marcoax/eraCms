<?php

namespace App\View\Components\Website\Partials;

use App\Models\Article;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class CallToActionBanner extends Component
{
    public ?Article $item;

    /**
     * Create a new component instance.
     */
    public function __construct(public int $articleId)
    {
        $this->item = Article::find($articleId);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        if (! $this->item) {
            return '';
        }

        return view('components.website.partials.call-to-action-banner');
    }
}
