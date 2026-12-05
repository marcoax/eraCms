<?php

namespace App\eraCms\Tools\Media;

final class ImageCacheKey
{
    public static function variantPrefix(string $src): string
    {
        return self::readableName($src).'_'.substr(hash('sha256', $src), 0, 12).'_';
    }

    /**
     * Variants written before the source hash existed: readable name only.
     */
    public static function legacyVariantPrefix(string $src): string
    {
        return self::readableName($src).'_v2_';
    }

    private static function readableName(string $src): string
    {
        return str_replace(['.', ' '], '_', basename($src));
    }

    public static function v2(string $src, ImageVariantRequest $request, string $sourceRevision): string
    {
        $new_name = self::variantPrefix($src).'v2';
        $new_name .= '_'.($request->width ?? 0);
        $new_name .= '_'.($request->height ?? 0);
        $new_name .= '_'.$request->fit->value;
        $new_name .= '_'.$request->position;
        $new_name .= '_'.ltrim($request->matte, '#');
        $new_name .= '_'.$request->quality;
        $new_name .= $request->filters !== [] ? '_'.substr(md5(json_encode($request->filters)), 0, 8) : '';
        $new_name .= '_'.$sourceRevision;
        $new_name .= '.'.$request->format;

        return $new_name;
    }
}
