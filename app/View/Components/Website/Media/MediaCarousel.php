<?php

namespace App\View\Components\Website\Media;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class MediaCarousel extends Component
{
    /**
     * Backs `<x-website.media.carousel>`, registered in WebsiteServiceProvider:
     * the tag and the class name differ, so Blade cannot guess the class.
     */
    public function __construct(public $item, public string $carousel_identifier = 'page-carousel', public ?int $categoryId = null, public string $config = 'eraCms.image.medium') {}

    /**
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.website.media.carousel');
    }

    /**
     * The slides: the item's loaded published gallery, narrowed to the category
     * when one is set.
     */
    public function gallery(int $limit = 0)
    {
        return $this->item->publishedGallery
            ->when($this->categoryId, fn ($gallery) => $gallery->where('media_category_id', $this->categoryId))
            ->when($limit > 0, fn ($gallery) => $gallery->take($limit));
    }
}
