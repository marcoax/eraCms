<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Domain\Admin\AdminSectionContext;
use App\Models\AdminUser;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminRole
{
    protected AdminSectionContext $context;

    protected Request $request;

    public function handle(Request $request, Closure $next): mixed
    {
        $context = $this->resolveContext($request);

        if ($context === null) {
            return $this->redirectIfUnauthorized();
        }

        $this->request = $request;
        $this->context = $context;

        if ($this->getCurrentAction() === 'delete') {
            if ($this->canDelete()) {
                return $next($request);
            }

            return $this->redirectIfUnauthorized();
        }

        if ($this->canAccess()) {
            return $next($request);
        }

        return $this->redirectIfUnauthorized();
    }

    public function canAccess(): bool
    {
        return $this->hasSectionRole() && $this->specialRules() && $this->canReachTarget();
    }

    public function specialRules(): bool
    {
        if ($this->context->modelName() === 'Shop' && ! cmsUserHasRole(['su', 'admin']) && $this->isList()) {
            return false;
        }

        return true;
    }

    public function isList(): bool
    {
        return $this->context->isList;
    }

    public function getCurrentAction(): ?string
    {
        return $this->request->segment(2);
    }

    public function canDoAction(string $action): bool
    {
        return auth_user('admin')->action($action, $this->context->config);
    }

    public function redirectIfUnauthorized(): RedirectResponse
    {
        return redirect(admin_resolve_path());
    }

    protected function isWritable(): bool
    {
        return ! $this->context->config->isReadOnly();
    }

    protected function hasSectionRole(): bool
    {
        $roles = $this->context->roles();

        return $roles === null || cmsUserHasRole($roles);
    }

    protected function canReachTarget(): bool
    {
        return ! $this->targetsSuperUser() || cmsUserHasRole('su');
    }

    protected function isOwnRecord(): bool
    {
        $userId = auth()->guard('admin')->id();

        return $userId !== null && cmsUserIsOwner($this->context->modelId, $userId);
    }

    private function targetsSuperUser(): bool
    {
        if ($this->context->modelId === null || $this->context->modelClass() !== AdminUser::class) {
            return false;
        }

        return AdminUser::query()
            ->whereKey($this->context->modelId)
            ->whereHas('roles', function ($query) {
                $query->where('name', 'su');
            })
            ->exists();
    }

    /**
     * Where the section comes from. Overridden when it is not a route parameter.
     */
    protected function resolveContext(Request $request): ?AdminSectionContext
    {
        return AdminSectionContext::fromRoute($request);
    }
}
