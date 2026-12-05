<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

enum SeoSuggestionVerdict: string
{
    case OK = 'ok';
    case INSUFFICIENT = 'insufficient';
}
