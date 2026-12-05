<?php

namespace App\eraCms\Translatable;

use Illuminate\Database\Eloquent\Builder;

trait MaTranslatableHelperTrait
{
    public function scopeTranslation(Builder $query, $key, $value, $locale = null)
    {
        return $query->whereHas('translations', function (Builder $query) use ($key, $value, $locale) {
            $query->where($this->getTranslationsTable().'.'.$key, 'LIKE', $value);
            $query->when($locale, fn ($query) => $query->where($this->getTranslationsTable().'.'.$this->getLocaleKey(), '=', $locale));

        });
    }

    public function scopeTranslationOrderable(Builder $query, $sorta, $sortaType, $locale)
    {
        return $this->scopeJoinTranslation($query, $locale)->orderBy('t.'.$sorta, $sortaType);
    }

    public function scopeJoinTranslation(Builder $query, $locale)
    {
        if (is_null($query->getQuery()->columns)) {
            $query->select($this->getTable().'.*');
        }

        return $query->join($this->getTranslationsTable().' as  t', 't.'.$this->getRelationKey(), '=', $this->getTable().'.id')
            ->where('t.'.$this->getLocaleKey(), '=', $locale)
            ->groupBy($this->getTable().'.id')
            ->with('translations');
    }

    public function scopeTranslatedContent(Builder $query)
    {
        return $query->whereHas('translations', function ($query) {
            $query->where('locale', app()->getLocale())->where('title', '!=', '');
        });
    }

    public static function getByTranslationSlug(string $slug, string $locale)
    {
        return self::WhereTranslation('slug', $slug, $locale)->first();
    }

    public function isAttributeTranslatable($key): bool
    {
        return property_exists($this, 'translatedAttributes') && in_array($key, $this->translatedAttributes);
    }

    public function getTranslatablesAttribute()
    {
        $this->translatables = [];
        foreach (config('app.locales') as $locale => $value) {
            foreach ($this->translatedAttributes as $attribute) {
                $attribute_key = $attribute.'_'.$locale;
                $this->translatables[$attribute_key] = optional($this->translate($locale))->{$attribute};
            }
        }

        return $this->translatables;
    }

    public function getTranslationsTableName()
    {

        return app()->make($this->getTranslationModelName())->getTable();
    }
}
