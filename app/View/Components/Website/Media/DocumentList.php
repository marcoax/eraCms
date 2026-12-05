<?php

namespace App\View\Components\Website\Media;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class DocumentList extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(public $item, public ?int $category = null, public int $limit = 0) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.website.media.document-list');
    }

    public function gallery(int $limit = 0)
    {
        return $this->item->docsLocale()
            ->when($this->category, fn ($query) => $query->where('media_category_id', $this->category))
            ->sorted()
            ->when($limit > 0, fn ($query) => $query->limit($limit))
            ->get();
    }

    public function hasGallery(): bool
    {
        $query = $this->item->docsLocale();

        if ($this->category) {
            $query = $query->where('media_category_id', $this->category);
        }

        return $query->exists();
    }
}
