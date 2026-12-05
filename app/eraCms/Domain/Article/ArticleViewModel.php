<?php

namespace App\eraCms\Domain\Article;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\View\View;

class ArticleViewModel extends WebsiteViewModel
{
    public function index(): View
    {
        $article = $this->getPage('home');
        PageMeta::apply($article);
        $template = $this->handleTemplate($article);

        return view($template, compact('article'));
    }

    public function intro(): View
    {
        $article = $this->getPage('home');
        PageMeta::apply($article);

        return view('website.home', compact('article'));
    }

    public function show(string $parent, string $child = ''): View|RedirectResponse
    {
        $article = (! $child) ? $this->getParentPage($parent) : $this->getSubPage($parent, $child);
        if ($this->validatePage($article)) {
            PageMeta::apply($article);
            $template = $this->handleTemplate($article);

            return view($template, compact('article'));
        }

        return $this->handleMissingPage();
    }

    protected function getParentPage(string $parent): Article|false|null
    {
        $page = $this->getPage($parent);
        // Return false if page has parented because this method is used only for parent page

        return ($page && $page->parent_id != 0) ? false : $page;
    }

    public function getSubPage(string $parent, string $child): Article|false
    {
        $parent = $this->getPage($parent);
        $child = $this->getPage($child);

        if (! $parent || ! $child) {
            return false;
        }

        if ($parent->id != $child->parent_id) {
            return false;
        }

        return $child;
    }

    public function handleTemplate(Article $article): string
    {
        $fallback_locale = Config::get('app.fallback_locale');
        $template = ($article->template_id) ? $article->template->value : $article->{'slug:'.$fallback_locale};

        return (view()->exists('website.'.$template)) ? 'website.'.$template : 'website.normal';
    }

    public function validatePage(Article|false|null $article): bool
    {
        return $article && $article->slug != 'home' && $article->is_active == 1;
    }

    public function handle(string $parent, string $child = ''): View|RedirectResponse
    {
        if ($parent == 'home') {
            return $this->index();
        }
        if ($parent == 'intro') {
            return $this->intro();
        }

        return $this->show($parent, $child);
    }
}
