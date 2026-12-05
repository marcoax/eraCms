<?php

namespace App\View\Components\Website\News;

use App\eraCms\Builders\NewsBuilder;
use App\Models\News;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The tag filter of the news list: one chip per tag that has published news.
 */
class Tags extends Component
{
    /**
     * @var Collection<int, Tag>
     */
    public Collection $tags;

    public function __construct(public string $active = '')
    {
        $this->tags = Tag::query()->whereHas('news', fn (NewsBuilder $query) => $query->published())->orderBy('title')->get();
    }

    public function render(): string|View
    {
        return view('components.website.news.tags');
    }

    public function listUrl(?string $tagSlug = null): string
    {
        return News::listUrl($tagSlug);
    }
}
