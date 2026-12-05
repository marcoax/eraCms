<?php

namespace App\eraCms\Domain\Location;

use App\eraCms\SeoTools\RoutePattern;

trait LocationPresenter
{
    public function getFullSlug(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();

        return RoutePattern::resolve('shop', $locale, ['location' => $this->{'slug:'.$locale}]);
    }

    public function getPermalink(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();

        return (string) url_locale($this->getFullSlug($locale), $locale);
    }

    public function getNavTitleAttribute()
    {
        return ($this->menu_title) ? $this->menu_title : $this->title;
    }

    public function getNavLinkAttribute()
    {
        return $this->getPermalink();
    }

    public function display($separator): string
    {
        $display = '';
        $display .= $this->street;
        if ($this->number) {
            $display .= ', '.$this->number;
        }
        $display .= $separator;
        $display .= $this->zip_code.' '.$this->city.' ('.$this->province.')';
        $display .= $separator;
        $display .= optional($this->country)->name;
        if ($this->phone) {
            $display .= $separator;
            $display .= $this->phone;
        }
        if ($this->mobile) {
            $display .= $separator;
            $display .= $this->mobile;
        }
        if ($this->email) {
            $display .= $separator;
            $display .= ''.$this->email;
        }
        if ($this->link) {
            $display .= $separator;
            $display .= '<a href="'.$this->link.'" class="color-6 text-break" target="_new">'.$this->link.'</a>';
        }

        return $display;
    }

    public function getDisplayInlineAttribute(): string
    {
        return $this->display(' - ');
    }

    public function getDisplayBlockAttribute(): string
    {
        return $this->display('<br>');
    }
}
