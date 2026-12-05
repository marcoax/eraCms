<?php

namespace App\eraCms\Domain\News;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\Models\News;

class NewsViewModel extends WebsiteViewModel
{
    public function index(string $tag = '')
    {
        $article = $this->getCurrentPage();
        $news = News::with(['imageMedia', 'tags'])->itemList($tag, config('eraCms.website.option.pagination.news_index'));
        if ($news->currentPage() > $news->lastPage()) {
            return redirect(News::listUrl($tag));
        }

        PageMeta::apply($article, titleSuffix: $tag);

        return view('website.news.index', compact('article', 'tag', 'news'));
    }

    public function show(string $slug)
    {
        $news = News::published()->whereTranslation('slug', $slug, app()->getLocale())->first();
        $article = $this->getCurrentPage();
        if ($news instanceof News) {
            PageMeta::apply($news);
            $locale_article = $news;

            return view('website.news.single', compact('article', 'news', 'locale_article'));
        }

        return redirect(url_locale('/'));
    }
}
