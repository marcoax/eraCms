<?php

namespace App\eraCms\Domain\Website\Decorator;

use App\Models\Article;

/**
 * Renders the main navigation links for the Slide Menu.
 *
 * Per ADR-0002 every Navigation Menu Type owns its link views: this decorator
 * differs from HtmlItemMenu and HtmlOverlayMenu only in the views it resolves.
 */
class HtmlSlideMenu extends HtmlMenu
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
                $html .= view('website.navbar.slide_dropdown', compact('page', 'children', 'active', 'currentPageId'));
            } else {
                $html .= view('website.navbar.slide_item', compact('page', 'active'));
            }
        }

        return $html;
    }
}
