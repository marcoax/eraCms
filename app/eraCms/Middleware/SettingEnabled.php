<?php

namespace App\eraCms\Middleware;

use App\eraCms\Tools\Features;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

/**
 * `setting:{key}`: the route answers only while the Setting {key} is switched on, the same Features::hasFeature() check
 * the views use to show its links: a missing Setting, '' or '0' keep it closed.
 */
class SettingEnabled
{
    public function handle(Request $request, Closure $next, string $key): mixed
    {
        if (Features::hasFeature($key)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(404);
        }

        return Redirect::to('/');
    }
}
