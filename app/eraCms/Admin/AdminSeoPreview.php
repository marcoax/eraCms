<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\SeoTools\PageMeta;
use App\eraCms\Translatable\TranslatedField;
use App\Models\Article;
use Illuminate\Database\Eloquent\Model;

/** Live SEO search preview inputs and locale URLs, resolved without writing translations or permalinks. */
final class AdminSeoPreview
{
    private const SLUG_MARKER = '__eracms_preview_slug__';

    /**
     * @return array<string, mixed>
     */
    public static function forModel(Model&HasFieldSpec $model): array
    {
        $locales = [];
        $slugMarker = self::SLUG_MARKER;
        foreach (array_keys(TranslatedField::locales()) as $locale) {
            $fields = [];
            foreach (array_unique([...array_merge(...array_values(PageMeta::textFields())), 'seo_no_index']) as $field) {
                $value = TranslatedField::value($model, $field, $locale);
                $fields[$field] = [
                    'name' => TranslatedField::name($model, $field, $locale),
                    'value' => $value === null ? null : (string) $value,
                ];
            }
            $url = self::url($model, $locale);
            $copy = self::copyForPreview($model);
            $permalink = null;
            if (method_exists($model, 'getPermalinkWithoutSaving')) {
                $permalinkKey = 'permalink:'.$locale;
                $copy->setAttribute($permalinkKey, $slugMarker);
                $permalink = [
                    'name' => TranslatedField::name($model, 'permalink', $locale),
                    'value' => (string) TranslatedField::value($model, 'permalink', $locale),
                    'urlTemplate' => self::url($copy, $locale),
                ];
                $copy->setAttribute($permalinkKey, null);
            }
            $slugKey = in_array('slug', $model->translatedAttributes ?? [], true) ? 'slug:'.$locale : 'slug';
            $copy->setAttribute($slugKey, $slugMarker);
            $urlTemplate = self::url($copy, $locale);
            $copy->setAttribute($slugKey, 'home');
            $locales[$locale] = [
                'fields' => $fields,
                'url' => $url,
                'permalink' => $permalink,
                'urlTemplate' => $urlTemplate,
                'homeUrl' => self::url($copy, $locale),
                'slug' => ['name' => TranslatedField::name($model, 'slug', $locale), 'value' => (string) TranslatedField::value($model, 'slug', $locale)],
            ];
        }

        return [
            'slugMarker' => $slugMarker,
            'siteName' => (string) config('eraCms.website.option.app.name'),
            'textFields' => PageMeta::textFields(),
            'locales' => $locales,
            'limits' => config('eraCms.admin.option.seo_preview'),
        ];
    }

    /**
     * Relation preview data uses constant URL work and already loaded localized choice slugs; never saves models.
     *
     * @param  iterable<Model>  $choices
     * @return array<string, mixed>|null
     */
    public static function forRelationChoices(Model $model, string $field, iterable $choices, string $foreignKey): ?array
    {
        $relation = match (true) {
            $field === 'category_id' && method_exists($model, 'getPermalinkWithoutSaving') => 'category',
            $field === 'parent_id' && $model instanceof Article && data_get($model->sluggable, 'slug.translatable', true) => 'parent',
            default => null,
        };
        if ($relation === null || ! method_exists($model, $relation)) {
            return null;
        }
        $marker = '__eracms_preview_relation__';
        $related = $model->{$relation}()->getRelated();
        foreach (array_keys(TranslatedField::locales()) as $locale) {
            $related->setAttribute('slug:'.$locale, $marker);
        }
        $slugs = [];
        foreach ($choices as $choice) {
            foreach (array_keys(TranslatedField::locales()) as $locale) {
                $slugs[$choice->getAttribute($foreignKey)][$locale] = $relation === 'parent' && $choice->getAttribute('slug:it') === 'home'
                    ? null : (string) $choice->{'slug:'.$locale};
            }
        }

        return [
            'marker' => $marker,
            'templates' => self::urlsForRelationChoice($model, $field, $related),
            'empty' => self::urlsForRelationChoice($model, $field, null),
            'slugs' => $slugs,
        ];
    }

    /**
     * URL templates for an already loaded parent/category select choice; never fetches choices or writes models.
     *
     * @return array<string, array{urlTemplate: string, homeUrl: string}>|null
     */
    private static function urlsForRelationChoice(Model $model, string $field, ?Model $choice): ?array
    {
        $relation = ['category_id' => 'category', 'parent_id' => 'parent'][$field] ?? null;
        if ($relation === null || ! method_exists($model, $relation) || ! method_exists($model, 'getFullSlug')) {
            return null;
        }
        $copy = self::copyForPreview($model);
        $copy->setRelation($relation, $choice);
        $urls = [];
        foreach (array_keys(TranslatedField::locales()) as $locale) {
            if (method_exists($copy, 'getPermalinkWithoutSaving')) {
                $copy->setAttribute('permalink:'.$locale, null);
            }
            $slugKey = in_array('slug', $copy->translatedAttributes ?? [], true) ? 'slug:'.$locale : 'slug';
            $copy->setAttribute($slugKey, self::SLUG_MARKER);
            $urls[$locale]['urlTemplate'] = self::url($copy, $locale);
            $copy->setAttribute($slugKey, 'home');
            $urls[$locale]['homeUrl'] = self::url($copy, $locale);
        }

        return $urls;
    }

    private static function copyForPreview(Model $model): Model
    {
        $copy = clone $model;
        if ($model->relationLoaded('translations')) {
            $copy->setRelation('translations', $model->getRelation('translations')->map(fn (Model $translation): Model => clone $translation));
        }

        return $copy;
    }

    private static function url(Model $model, string $locale): string
    {
        if (method_exists($model, 'getPermalinkWithoutSaving')) {
            return $model->getPermalinkWithoutSaving($locale);
        }
        // An unsaved Article has no slug: null must not localize the current admin request URL.
        if (! $model->exists && method_exists($model, 'getFullSlug')) {
            $slug = ! data_get($model->sluggable ?? [], 'slug.translatable', true)
                ? $model->getAttribute('slug') : $model->getFullSlug($locale);

            return (string) url_locale((string) $slug, $locale);
        }

        return ma_get_admin_preview_url($model, $locale);
    }
}
