<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Domain\Admin\AdminSectionContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminCrudRole extends AdminStoreRole
{
    public function canAccess(): bool
    {
        return parent::canAccess()
            && (! $this->request->routeIs('admin.crud.duplicate') || $this->canDoAction('copy-modal'));
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $context = $this->resolveContext($request);

        if ($context === null || strcasecmp($context->modelName(), (string) $request->route('model')) !== 0) {
            throw new NotFoundHttpException('Unknown section.');
        }

        return parent::handle($request, $next);
    }

    public function redirectIfUnauthorized(): never
    {
        throw new AccessDeniedHttpException('No role on the section.');
    }

    protected function resolveContext(Request $request): ?AdminSectionContext
    {
        return AdminSectionContext::fromSectionParameter($request);
    }
}
