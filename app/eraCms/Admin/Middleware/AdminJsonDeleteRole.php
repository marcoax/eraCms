<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Admin\Middleware\Concerns\RejectsUnknownSection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Guards the JSON delete of a section record — the list's bulk delete, the page's
 * block list — with the rule of the row delete: a role on the section and the
 * section's `delete` action. An unknown section is a 404, a refused delete a 403.
 */
class AdminJsonDeleteRole extends AdminDeleteRole
{
    use RejectsUnknownSection;

    /**
     * The path starts with `api/`, so the action is not read from its segment.
     */
    public function getCurrentAction(): string
    {
        return 'delete';
    }

    public function redirectIfUnauthorized(): never
    {
        throw new AccessDeniedHttpException('Delete not allowed on the section.');
    }
}
