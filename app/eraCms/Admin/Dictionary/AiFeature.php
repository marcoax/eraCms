<?php

namespace App\eraCms\Admin\Dictionary;

enum AiFeature: string
{
    case SeoSuggestion = 'seo_suggestion';
    case PlaceholderContent = 'placeholder_content';
    case TextRevision = 'text_revision';
    case Playground = 'playground';
}
