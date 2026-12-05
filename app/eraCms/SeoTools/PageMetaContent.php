<?php

namespace App\eraCms\SeoTools;

use App\eraCms\Admin\Contracts\HasFieldSpec;

interface PageMetaContent extends HasFieldSpec
{
    public function getPermalink(?string $locale = null): string;
}
