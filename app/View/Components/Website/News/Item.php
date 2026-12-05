<?php

namespace App\View\Components\Website\News;

use App\Models\News;
use Illuminate\View\Component;
use Illuminate\View\View;

class Item extends Component
{
    /**
     * The card's meta line: the featured label or the first tag, beside the publication date.
     */
    public string $meta;

    public ?string $imageUrl;

    public function __construct(public News $post, public bool $featured = false)
    {
        $this->meta = implode(' · ', array_filter($featured
            ? [trans('website.news.featured'), $post->getCardDate()]
            : [$post->getCardDate(), $post->tags->first()?->title]
        ));
        $this->imageUrl = $post->hasImageMedia() ? era_image_url($post->imageMedia?->file_name, config($featured ? 'eraCms.image.medium' : 'eraCms.image.defaults')) : null;
    }

    public function render(): View
    {
        return view('components.website.news.item');
    }
}
