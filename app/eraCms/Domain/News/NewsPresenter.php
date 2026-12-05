<?php

namespace App\eraCms\Domain\News;

use App\eraCms\SeoTools\RoutePattern;
use App\eraCms\Tools\StringHelper;

trait NewsPresenter
{
    public function getPermalink(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();
        $url = RoutePattern::resolve('news', $locale).'/'.$this->{'slug:'.$locale};

        return (string) url_locale($url, $locale);
    }

    /**
     * The news list, filtered by one tag when a slug is given.
     */
    public static function listUrl(?string $tagSlug = null): string
    {
        $url = RoutePattern::resolve('news', get_locale());

        return (string) url_locale($tagSlug ? $url.'/tags/'.$tagSlug : $url);
    }

    /**
     * The news publication date in the site date format.
     *
     * It lives here rather than in `DatePresenter` because it names one column:
     * `Course` shares that trait and has no `published_at` at all.
     */
    public function getFormattedDate(): ?string
    {
        return $this->published_at?->format(config()->string('eraCms.website.option.date_format'));
    }

    /**
     * The news publication date as the site's news card shows it.
     */
    public function getCardDate(): ?string
    {
        return $this->published_at?->format(config()->string('eraCms.website.option.date_format'));
    }

    public function getExcerpt($length = 200, $strip = false)
    {
        $description = ($strip) ? strip_tags($this->description) : $this->description;

        return StringHelper::truncate($description, $length);
    }
}
