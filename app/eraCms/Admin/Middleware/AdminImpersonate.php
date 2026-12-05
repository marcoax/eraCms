<?php

namespace App\eraCms\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminImpersonate
{
    public function handle(Request $request, Closure $next): mixed
    {
        return cmsUserHasRole('su') ? $next($request) : redirect(admin_resolve_path());
    }
}
