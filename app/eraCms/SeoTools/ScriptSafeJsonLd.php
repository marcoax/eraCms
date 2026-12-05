<?php

namespace App\eraCms\SeoTools;

use Artesaos\SEOTools\JsonLd;

/**
 * The seotools JSON-LD block, encoded so that no value can close its `<script>`:
 * `<` and `>` are written as `<` and `>`, which decode to the same JSON.
 */
class ScriptSafeJsonLd extends JsonLd
{
    public const int JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;

    /**
     * @param  bool  $minify
     */
    public function generate($minify = false): string
    {
        $generated = array_merge(['@context' => 'https://schema.org'], $this->convertToArray());

        return '<script type="application/ld+json">'.json_encode($generated, self::JSON_FLAGS).'</script>';
    }
}
