<?php

namespace App\eraCms\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAuthenticate
{
    /**
     * Admin AJAX/JSON requests return a JSON 401; ordinary pages redirect to login.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        if (! auth()->guard('admin')->check()) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['message' => __('api.errors.unauthorized')], 401);
            }

            return redirect(admin_resolve_route('/login'));
        }

        return $next($request);
    }
}
