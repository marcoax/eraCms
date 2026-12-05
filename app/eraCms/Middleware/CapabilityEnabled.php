<?php

namespace App\eraCms\Middleware;

use App\eraCms\Domain\Website\Capability;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

/**
 * `capability:{name}`: a misspelt name throws a ValueError instead of reading as switched off.
 *
 * Switched off, a User or Admin API path answers 404 as JSON even without `Accept: application/json`:
 * the request is marked as wanting JSON so the exception handler renders the same body
 * as for a client that sent the header. Website paths, `api/newsletter` included, answer 404 JSON
 * only when the request expects JSON, and redirect home otherwise.
 */
class CapabilityEnabled
{
    public function handle(Request $request, Closure $next, string $capability): mixed
    {
        if (Capability::from($capability)->enabled()) {
            return $next($request);
        }

        if ($request->is('api/v1/*', 'api/admin/v1/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        if ($request->expectsJson()) {
            abort(404);
        }

        return Redirect::to('/');
    }
}
