<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Domain\Admin\TextRevision\TextRevisionSection;

/**
 * Text Revision is open only to the roles of the section's `text_revision` entry in `list.php`,
 * holding a role on the section; any other admin user gets a 403.
 */
class AdminTextRevisionRole extends AdminGeneratorRole
{
    public function canAccess(): bool
    {
        return TextRevisionSection::isAllowed($this->context->config) && parent::canAccess();
    }
}
