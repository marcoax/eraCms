<?php

namespace App\eraCms\Sluggable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait Sluggable
{
    protected $value;

    protected $source_value;

    protected $slug_attribute;

    public function setSlugAttributes($slug_attribute): static
    {
        $this->slug_attribute = $slug_attribute;

        return $this;
    }

    public function sluggy(Model $model, $value, $source_value)
    {
        $count = 0;
        $this->value = $value;
        $this->source_value = $source_value;

        $slug = ($this->canUpdateSlug($this->value)) ? ma_sluggy($this->source_value) : Str::lower((string) $this->value);

        if ($model->id != '') {
            if ($model::where('slug', $slug)->where('id', '!=', $model->id)->count()) {
                $count = $this->countSlugCopies($model::where('id', '!=', $model->id), $slug);
            }
        } else {
            if ($model::where('slug', $slug)->count()) {
                $count = $this->countSlugCopies($model::query(), $slug);
            }
        }

        return $count ? "{$slug}-{$count}" : $slug;
    }

    /**
     * Counts the slug and its numbered copies (`slug`, `slug-1`, …). The LIKE prefix is bound
     * and only narrows the candidates: `%` and `_` in the slug can widen it, a backslash is
     * turned into `_` so it cannot escape anything. The exact match is the quoted regex below.
     *
     * @param  Builder<Model>  $query
     */
    private function countSlugCopies(Builder $query, string $slug): int
    {
        $copyPattern = '/^'.preg_quote($slug, '/').'(-[0-9]+)?$/';

        return $query->where('slug', 'like', str_replace('\\', '_', $slug).'%')
            ->pluck('slug')
            ->filter(fn (string $existingSlug): bool => preg_match($copyPattern, $existingSlug) === 1)
            ->count();
    }

    /**
     * The source value is passed in: resolving it from the request would tie this trait
     * to an HTTP context it has no business knowing about.
     */
    public function sluggyTranslatable(Model $model, $value, $source_value, $locale = '')
    {
        $count = 0;
        $this->value = $value;

        $this->source_value = $this->composeSlug($model, $source_value, $locale);
        $slug = ($this->canUpdateSlug($this->value)) ? ma_sluggy($this->source_value.'', '-', $locale) : Str::lower((string) $this->value);

        if ($slug == '') {
            return '';
        }

        if ($model->id != '') {
            if ($model::WhereTranslation('slug', $slug, $locale)->where('id', '!=', $model->id)->count()) {
                $count = $model::WhereTranslation('slug', $slug, $locale)->where('id', '!=', $model->id)->count();
            }
        } else {
            if ($model::WhereTranslation('slug', $slug, $locale)->count()) {
                $count = $model::WhereTranslation('slug', $slug, $locale)->count();
            }
        }

        return ($count) ? "{$slug}-{$count}" : $slug;
    }

    protected function canUpdateSlug($slug_value = '')
    {
        if ($this->getSlugIsUpdatable() == true) {
            return true;
        }

        return $slug_value == '';
    }

    protected function getSlugIsUpdatable()
    {
        return (isset($this->slug_attribute['updatable'])) ? $this->slug_attribute['updatable'] : false;
    }

    protected function composeSlug($model, $string_to_slug, $locale)
    {
        if (method_exists($model, 'slugComposer')) {
            return $model->slugComposer($string_to_slug, $locale);
        }

        return $string_to_slug;
    }
}
