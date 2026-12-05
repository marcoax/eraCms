<?php

namespace App\View\Components\Website\News;

use App\Models\News;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Class Single.
 */
class Single extends Component
{
    /**
     * The eyebrow above the title: publication date and first tag.
     */
    public string $meta;

    public string $heroImageUrl;

    public function __construct(public News $news, public string $listTitle = '')
    {
        $this->meta = implode(' · ', array_filter([$news->getFormattedDate(), $news->tags->first()?->title]));
        $this->heroImageUrl = era_image_url($news->imageMedia?->file_name, config('eraCms.image.large'));
    }

    public function render(): View
    {
        return view('components.website.news.single');
    }

    public function listUrl(?string $tagSlug = null): string
    {
        return News::listUrl($tagSlug);
    }
}
