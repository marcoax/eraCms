<?php

namespace App\eraCms\Api\Admin\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admits to the Admin API only an active operator who may hold API tokens, after `auth:admin-api`.
 *
 * The guard alone is not enough: Sanctum's stateful branch returns a `web` session user before it
 * checks the provider, so a website user's session would pass. Active state and roles are read on
 * every request, so deactivating an operator or removing their role stops their tokens at once.
 */
class AdminApiOperator
{
    public function handle(Request $request, Closure $next): mixed
    {
        $operator = Auth::guard('admin-api')->user();

        if (! $operator instanceof AdminUser || ! $operator->is_active || ! $operator->canHoldApiTokens()) {
            throw new AuthenticationException(guards: ['admin-api']);
        }

        $adminGuard = Auth::guard('admin');
        $previousUser = $adminGuard->hasUser() ? $adminGuard->user() : null;
        $adminGuard->setUser($operator);

        try {
            return $next($request);
        } finally {
            if ($previousUser !== null) {
                $adminGuard->setUser($previousUser);
            } else {
                $adminGuard->forgetUser();
            }
        }
    }
}
