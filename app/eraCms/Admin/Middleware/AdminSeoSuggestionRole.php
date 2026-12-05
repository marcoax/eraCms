<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSection;

/**
 * SEO Suggestions are open only to the roles of the section's `seo_suggestion` entry in
 * `list.php` (every role on the section when it lists none); any other admin user gets a 403.
 */
class AdminSeoSuggestionRole extends AdminGeneratorRole
{
    public function canAccess(): bool
    {
        return SeoSuggestionSection::isAllowed($this->context->config) && parent::canAccess();
    }
}
