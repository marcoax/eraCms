<?php

namespace App\eraCms\Admin\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SetLocaleAdmin
{
    public function __construct(private Application $app) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $user = Auth::guard('admin')->user();
        $locale = $user instanceof AdminUser ? $user->getAttribute('locale') : null;

        $this->app->setLocale(is_string($locale) ? $locale : 'it');

        return $next($request);
    }
}
