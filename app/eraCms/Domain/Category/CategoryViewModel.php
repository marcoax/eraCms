<?php

namespace App\eraCms\Domain\Category;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Category;
use Illuminate\Support\Str;

class CategoryViewModel extends WebsiteViewModel
{
    public function index()
    {
        $article = $this->getCurrentPage();

        if (! $article) {
            return $this->handleMissingPage();
        }

        PageMeta::apply($article);
        $template = ($article->template_id) ? $article->template->value : 'categories';

        return view('website.'.$template, ['article' => $article]);
    }

    public function show($slug)
    {
        $category = Category::findBySlug($slug, app()->getLocale());
        if ($category) {
            $article = $this->getPage('progetti');
            PageMeta::apply($category);
            $locale_article = $category;
            $products = $category->products()->published()->visibleOnWebsite()->orderBy('sort')->with('price_rules')->get();
            $template = 'category';
            $categoryExcerpt = Str::limit(trim(strip_tags((string) $category->description)), 200);
            $categories = Category::published()->get();

            return view('website.'.$template, compact('article', 'category', 'products', 'locale_article', 'categoryExcerpt', 'categories') + $this->catalogBreadcrumb());
        }

        return $this->handleMissingPage();
    }
}
