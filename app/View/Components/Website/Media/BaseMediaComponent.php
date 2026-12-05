<?php

namespace App\View\Components\Website\Media;

use Illuminate\Support\Collection as BaseCollection;
use Illuminate\View\Component;

class BaseMediaComponent extends Component
{
    protected ?BaseCollection $galleryCache = null;

    public function __construct(public $item, public ?int $category = null, public int $limit = 0) {}

    public function gallery(int $limit = 0): BaseCollection
    {
        if ($this->galleryCache === null) {
            $query = $this->item->gallery();

            if ($this->category) {
                $query = $query->where('media_category_id', $this->category);
            }

            $this->galleryCache = $query->sorted()->get();
        }

        return $limit > 0 ? $this->galleryCache->take($limit) : $this->galleryCache;
    }

    public function hasImageGallery(): bool
    {
        return $this->gallery()->isNotEmpty();
    }

    public function getGalleryCount(): int
    {
        return $this->gallery()->count();
    }

    public function shouldShowGallery(): bool
    {
        return $this->hasImageGallery() && ($this->limit === 0 || $this->getGalleryCount() > 0);
    }

    public function render()
    {
        return view('components.website.media.document-list');
    }
}
