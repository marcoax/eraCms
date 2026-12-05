<?php

namespace App\eraCms\Admin\Dictionary;

use Illuminate\Support\Str;

enum FormFieldGroup: string
{
    case SEO = 'seo';
    case MAIN = 'main';

    public static function of(string $fieldKey): self
    {
        return Str::startsWith($fieldKey, 'seo') ? self::SEO : self::MAIN;
    }

    public static function shown(bool $showSeo): self
    {
        return $showSeo ? self::SEO : self::MAIN;
    }
}
