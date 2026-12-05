<?php

namespace App\View\Components\Website\News;

use App\Models\News;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class Index extends Component
{
    /**
     * @param  LengthAwarePaginator<int, News>  $news
     */
    public function __construct(public LengthAwarePaginator $news, public string $tag = '') {}

    public function listUrl(): string
    {
        return News::listUrl();
    }

    public function render(): View
    {
        return view('components.website.news.index');
    }

    /**
     * The most recent news, set apart at the top of the first page.
     */
    public function featuredPost(): ?News
    {
        return $this->news->onFirstPage() ? $this->news->first() : null;
    }

    /**
     * @return Collection<int, News>
     */
    public function gridPosts(): Collection
    {
        return collect($this->news->items())->slice($this->featuredPost() ? 1 : 0);
    }

    public function paginate(): mixed
    {
        return $this->news->links('website.partials.pagination');
    }
}
