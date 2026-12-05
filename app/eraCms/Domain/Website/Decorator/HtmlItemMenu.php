<?php

namespace App\eraCms\Domain\Website\Decorator;

use App\Models\Article;

class HtmlItemMenu extends HtmlMenu
{
    public static function getItemLinks($current_page): string
    {
        $html = '';

        $menu = Article::menuItems()->get();
        $top = $menu->where('parent_id', 0);

        foreach ($top as $index => $page) {
            $children = $menu->where('parent_id', $page->id);
            $active = (! empty($current_page) && ($current_page->id == $page->id || $current_page->parent_id == $page->id)) ? 'active' : '';
            $currentPageId = $current_page?->id;

            if (optional($children)->count() > 0) {
                $html .= view('website.navbar.dropdown', compact('page', 'children', 'active', 'currentPageId'));
            } else {
                $html .= view('website.navbar.item', compact('page', 'active'));
            }
        }

        return $html;
    }
}
