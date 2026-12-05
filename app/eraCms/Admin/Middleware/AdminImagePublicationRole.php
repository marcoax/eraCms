<?php

namespace App\eraCms\Admin\Middleware;

/**
 * Authorizes publishing or hiding a gallery image of a record: editing the record's
 * section is required, and only super users and admins may do it. Like every other
 * JSON write on the record, a refusal is a 404 for an unknown section and a 403 for
 * a role the section does not grant.
 */
class AdminImagePublicationRole extends AdminJsonStoreRole
{
    public function canAccess(): bool
    {
        return cmsUserHasRole(['su', 'admin']) && parent::canAccess();
    }
}
