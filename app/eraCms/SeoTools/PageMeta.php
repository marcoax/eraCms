<?php

namespace App\eraCms\SeoTools;

use App\eraCms\Tools\StringHelper;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class PageMeta
{
    /**
     * Query strings that keep the full URL as canonical, because they change the page content.
     */
    private const CANONICAL_QUERY_STRINGS = ['page'];

    /**
     * @param  string|null  $title  replaces the title resolved from the content
     * @param  string|null  $titleSuffix  appended to the title after the configured separator
     */
    public static function apply(?PageMetaContent $content, ?string $title = null, ?string $titleSuffix = null): void
    {
        if ($content === null) {
            if ($title !== null) {
                SEOTools::setTitle($title);
            }

            return;
        }

        $title ??= self::contentTitle($content);

        if ($titleSuffix !== null && $titleSuffix !== '') {
            $title .= config('seotools.meta.defaults.separator').$titleSuffix;
        }

        SEOTools::setTitle($title);
        SEOTools::setDescription(strip_tags(Str::limit(self::seoField($content, 'description'), config('seotools.lara_setting.description'))));
        self::setSocialImage($content);
        SEOTools::setCanonical(empty(Request::only(self::CANONICAL_QUERY_STRINGS)) ? Request::url() : Request::fullUrl());

        if (data_get($content, 'seo_no_index')) {
            SEOTools::metatags()->addMeta('robots', 'noindex');
        }

        self::addAlternateLanguages($content);
        SEOTools::opengraph()->addProperty('url', Request::url());
    }

    /**
     * Public-page SEO fallback pairs, also used by the live admin preview.
     * The SEO field wins when nonempty; content title falls back to name only when null.
     *
     * @return array<string, array{string, string}>
     */
    public static function textFields(): array
    {
        return [
            'title' => ['seo_title', 'title'],
            'name' => ['seo_name', 'name'],
            'description' => ['seo_description', 'description'],
        ];
    }

    private static function contentTitle(PageMetaContent $content): string
    {
        return StringHelper::withoutTags(self::seoField($content, 'title') ?? self::seoField($content, 'name'));
    }

    private static function seoField(PageMetaContent $content, string $field): mixed
    {
        [$seoField, $contentField] = self::textFields()[$field];

        return (data_get($content, $seoField) != '')
            ? data_get($content, $seoField)
            : data_get($content, $contentField);
    }

    private static function setSocialImage(PageMetaContent $content): void
    {
        $imageConfig = config('eraCms.image.social');
        $fieldSpec = $content->getFieldSpec();
        $image = asset('website/images/logo-share.jpg');

        if (data_get($fieldSpec, 'image') && data_get($content, 'image')) {
            $image = era_image_url(data_get($content, 'image'), $imageConfig, data_get($fieldSpec, 'image.folder'));
        }

        SEOTools::opengraph()->addImage($image, ['width' => $imageConfig['w'], 'height' => $imageConfig['h']]);
        SEOTools::twitter()->addValue('image', $image);
    }

    /**
     * Only on a multi-language website; a content that ignores slug translation keeps the current path.
     */
    private static function addAlternateLanguages(PageMetaContent $content): void
    {
        $locales = array_keys(LaravelLocalization::getSupportedLocales());

        if (count($locales) < 2) {
            return;
        }

        foreach ($locales as $locale) {
            $url = data_get($content, 'ignore_slug_translation')
                ? LaravelLocalization::getLocalizedURL($locale)
                : LaravelLocalization::getLocalizedURL($locale, $content->getPermalink($locale));

            SEOMeta::addAlternateLanguage($locale, $url);
        }
    }
}
