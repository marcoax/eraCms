<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Admin\Middleware\Concerns\RejectsUnknownSection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Guards a JSON write on a section record — the list's inline edit, a child managed
 * from its parent's page — with the rule of the form save, super user protection
 * included: the `{section}` route parameter (or route default) names the section,
 * `{id}` the record. An unknown section is a 404, a section the admin user may not
 * edit a 403.
 */
class AdminJsonStoreRole extends AdminStoreRole
{
    use RejectsUnknownSection;

    public function redirectIfUnauthorized(): never
    {
        throw new AccessDeniedHttpException('No role on the section.');
    }
}
