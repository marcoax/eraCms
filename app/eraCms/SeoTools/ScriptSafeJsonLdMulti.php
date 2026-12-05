<?php

namespace App\eraCms\SeoTools;

use Artesaos\SEOTools\JsonLdMulti;

/**
 * The seotools JSON-LD groups, each one a {@see ScriptSafeJsonLd}.
 */
class ScriptSafeJsonLdMulti extends JsonLdMulti
{
    public function newJsonLd(): static
    {
        $this->index = count($this->list);
        $this->list[] = new ScriptSafeJsonLd($this->defaultJsonLdData);

        return $this;
    }
}
