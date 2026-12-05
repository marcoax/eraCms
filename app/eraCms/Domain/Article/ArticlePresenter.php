<?php

namespace App\eraCms\Domain\Article;

use App\Models\Article;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait ArticlePresenter
{
    public function getFullSlug($locale = ''): ?string
    {
        $locale = ($locale) ?: app()->getLocale();

        if ($this->parent && $this->parent->{'slug:it'} != 'home') {
            return $this->parent->{'slug:'.$locale}.'/'.$this->{'slug:'.$locale};
        }

        if ($this->{'slug:'.$locale} == 'home') {
            return '';
        }

        return $this->{'slug:'.$locale};
    }

    public function getPermalink(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();
        $url = ($this->sluggable['slug']['translatable']) ? $this->getFullSlug($locale) : $this->slug;

        return (string) url_locale($url, $locale);
    }

    public static function getPermalinkById($page_id, ?string $locale = null): ?string
    {
        $page = Article::find($page_id);

        return $page?->getPermalink($locale);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function navTitle(): Attribute
    {
        return new Attribute(
            get: fn (): string => $this->menu_title ?: $this->plainTitle(),
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function btnTitle(): Attribute
    {
        return new Attribute(
            get: fn (mixed $value, array $attributes): string => $this->menu_title ?: ($attributes['sub_title'] ?? '') ?: '',
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function navLink(): Attribute
    {
        return new Attribute(
            get: function (mixed $value, array $attributes): string {
                if ($this->slug == 'home') {
                    return '/';
                }

                if (Str::isUrl($attributes['link'] ?? null)) {
                    return $attributes['link'];
                }

                return $this->getPermalink();
            },
        );
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isFeaturedInMenu(): Attribute
    {
        return new Attribute(
            get: fn (): bool => in_array($this->id, config('eraCms.website.option.navigation.featured_page_ids', [])),
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function navCssClass(): Attribute
    {
        return new Attribute(
            get: fn (): string => 'nav-item-'.$this->{'slug:'.config('app.locale')},
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function breadcrumbColor(): Attribute
    {
        return new Attribute(
            get: fn (mixed $value, array $attributes): string => ($attributes['color'] ?? null)
                ? 'background-color:'.$attributes['color']
                : '',
        );
    }

    public function metaTagGinius(): void
    {
        $description = '';
        $title = '';
        SEOTools::opengraph()->addProperty('title', $title);
        SEOTools::opengraph()->addProperty('description', $description);
        SEOTools::twitter()->addValue('title', $title);
        SEOTools::twitter()->addValue('description', $description);
    }

    /**
     * @return Attribute<mixed, never>
     */
    protected function altSeoTitle(): Attribute
    {
        return new Attribute(
            get: fn (): mixed => $this->seo_title ?: $this->nav_title,
        );
    }
}
