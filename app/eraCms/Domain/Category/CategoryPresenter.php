<?php

namespace App\eraCms\Domain\Category;

use App\eraCms\SeoTools\RoutePattern;

trait CategoryPresenter
{
    public function getFullSlug(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();

        return RoutePattern::resolve('category', $locale, ['category' => $this->{'slug:'.$locale}]);
    }

    public function getPermalink(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();

        return (string) url_locale($this->getFullSlug($locale), $locale);
    }

    public function getNavTitleAttribute()
    {
        return $this->menu_title ?? $this->title;
    }

    public function getNavLinkAttribute()
    {
        return $this->link ?? $this->getPermalink();
    }
}
