<?php

namespace App\eraCms\Domain\Website;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

abstract class WebsiteViewModel
{
    protected $currentPage;

    public function __construct(string $page_slug = '')
    {
        if ($page_slug != '') {
            $this->setCurrentPage($page_slug);
        }
    }

    public function getPage(string $slug)
    {
        return Article::findBySlug($slug, app()->getLocale());
    }

    /**
     * The catalogue page the breadcrumb of a category or product links back to.
     *
     * @return array{catalogUrl: string, catalogTitle: string}
     */
    protected function catalogBreadcrumb(): array
    {
        $page = $this->getPage(Str::before(trans('routes.category'), '/'));

        return [
            'catalogUrl' => $page?->getPermalink() ?? url_locale('/'),
            'catalogTitle' => $page->menu_title ?? trans('website.product.catalog'),
        ];
    }

    public function handleMissingPage(): RedirectResponse
    {
        return redirect('/');
    }

    public function getCurrentPage(): mixed
    {
        return $this->currentPage;
    }

    public function setCurrentPage(string $page_slug): void
    {
        $this->currentPage = $this->getPage($page_slug);
    }

    public function handle(string $slug)
    {
        return ($slug == '') ? $this->index() : $this->show($slug);
    }
}
