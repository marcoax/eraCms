<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Tools\IconSet;
use Closure;
use Illuminate\Http\Request;

class UseAdminIconSet
{
    public function __construct(private IconSet $iconSet) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $this->iconSet->useAdmin();

        return $next($request);
    }
}
