<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentSection;

/**
 * Placeholder Content is open only to the roles of the section's `placeholder_content` entry in
 * `list.php`, holding a role on the section, on a section that is not `read_only` (an item is saved);
 * any other admin user gets a 403.
 */
class AdminPlaceholderContentRole extends AdminGeneratorRole
{
    public function canAccess(): bool
    {
        return $this->isWritable() && PlaceholderContentSection::isAllowed($this->context->config) && parent::canAccess();
    }
}
