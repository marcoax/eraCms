<?php

namespace App\eraCms\Builders;

use App\Models\Article;

/**
 * @extends EraCmsBuilder<Article>
 */
class ArticleBuilder extends EraCmsBuilder
{
    /**
     * The articles the navbar can draw, in the negotiated language.
     *
     * The language filter keeps untranslated articles out of the menu: without
     * a translation `nav_title` falls back to an empty string, so the navbar
     * would draw a blank entry. Dropping the entry is the correct answer for an
     * untranslated article — the realistic way into that state is adding a
     * language to an already populated database.
     */
    public function menuItems(): mixed
    {
        return $this->publishedTranslated()->menu()
            ->with(['parent' => function ($query) {
                $query->published()->menu();
            }])
            ->orderBy('sort', 'Asc');
    }

    public function childrenMenu($id): ArticleBuilder
    {
        return $this->where('parent_id', $id)->where('top_menu', 1)->orderBy('sort');
    }

    public function pageChildren(string $id = ''): ArticleBuilder
    {
        return $this->where('parent_id', $id)->orderBy('sort');
    }

    public function top(): ArticleBuilder
    {
        return $this->where('parent_id', 0);
    }

    public function menu()
    {
        return $this->where('top_menu', 1);
    }

    public function footerMenu(): ArticleBuilder
    {
        return $this->where('footer_menu', 1);
    }
}
