<?php

namespace App\eraCms\Middleware;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

class ForceSSLMiddleware
{
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * @param  Request  $request
     */
    public function handle($request, Closure $next): mixed
    {
        if (config('eraCms.security.https')) {
            $this->app['request']->server->set('HTTPS', true);
        }

        return $next($request);
    }
}
