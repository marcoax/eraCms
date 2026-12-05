<?php

namespace App\eraCms\SeoTools;

use Illuminate\Support\Str;

trait SeoPermalinkResolver
{
    public function getFullSlug(?string $locale = null): string
    {
        $modelName = $this->resolveRouteName();
        $locale = $locale ?: get_locale();

        return RoutePattern::resolve(Str::plural($modelName), $locale, [
            'category' => $this->category?->{'slug:'.$locale},
            $modelName => $this->{'slug:'.$locale},
        ]);
    }

    public function resolveRouteName(): string
    {
        return strtolower(class_basename($this));
    }

    public function makePermalink(?string $locale = null): void
    {
        $locale = $locale ?: get_locale();
        $this->translateOrNew($locale)->permalink = $this->getFullSlug($locale);
        $this->save();
    }

    /** Resolve the current permalink or its slug-derived URL without saving missing permalinks. */
    public function getPermalinkWithoutSaving(string $locale): string
    {
        return (string) url_locale($this->{'permalink:'.$locale} ?: $this->getFullSlug($locale), $locale);
    }

    public function getPermalink(?string $locale = null): string
    {
        $locale = $locale ?: get_locale();
        $permalink = $this->{'permalink:'.$locale};

        if (! $permalink) {
            $this->makePermalink($locale);
            $permalink = $this->{'permalink:'.$locale};
        }

        return (string) url_locale($permalink, $locale);
    }
}
