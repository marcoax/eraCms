<?php

namespace App\eraCms\Api\User\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sanctum resolves the user from the web session or a bearer token without checking the account
 * state: reading it on every request makes a deactivation stop open sessions and issued tokens at once.
 */
class UserApiActiveUser
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Auth::guard('sanctum')->user();

        if (! $user instanceof User || ! $user->isActive()) {
            throw new AuthenticationException(guards: ['sanctum']);
        }

        return $next($request);
    }
}
