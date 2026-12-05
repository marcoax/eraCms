<?php

namespace App\eraCms\Admin\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;

/**
 * Authorizes the API token endpoints of an operator's profile: `create` for generating,
 * `manage` for listing and revoking. They are not section actions, so they
 * answer 403 instead of redirecting like AdminRole.
 */
class AdminProfileApiTokenRole
{
    public function handle(Request $request, Closure $next, string $ability): mixed
    {
        $operator = auth_user('admin');
        $owner = $request->route('adminUser');

        $isAllowed = $operator instanceof AdminUser && $owner instanceof AdminUser && match ($ability) {
            'create' => $operator->canCreateApiTokensFor($owner),
            'manage' => $operator->canManageApiTokensOf($owner),
            default => false,
        };

        abort_unless($isAllowed, 403);

        return $next($request);
    }
}
