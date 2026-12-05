<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Admin\Middleware\Concerns\RejectsUnknownSection;
use App\eraCms\Domain\Admin\AdminSectionContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Guards the generation endpoints of a section (Generated Field, SEO Suggestion),
 * which answer JSON: an unknown section is a 404 and a section the admin user
 * holds no role on is a 403, never a redirect.
 */
class AdminGeneratorRole extends AdminRole
{
    use RejectsUnknownSection;

    public function redirectIfUnauthorized(): never
    {
        throw new AccessDeniedHttpException('No role on the section.');
    }

    protected function resolveContext(Request $request): ?AdminSectionContext
    {
        return AdminSectionContext::fromSectionParameter($request);
    }
}
