<?php

namespace App\eraCms\Middleware;

use Closure;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiLocalization
{
    public function __construct(private Application $app) {}

    /**
     * @return JsonResponse|mixed
     */
    public function handle($request, Closure $next): mixed
    {
        $locale = self::negotiateLocale($request);

        $this->app->setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    /**
     * Pick the best supported locale for the request's Accept-Language header.
     *
     * Delegates the RFC 9110 parsing — comma separated lists, q-values and
     * region subtags such as `it-IT` — to Symfony, which already implements it.
     * Anything unsupported falls back to the application locale.
     */
    public static function negotiateLocale(Request $request): string
    {
        $fallback = (string) config('app.locale');
        $supported = array_values(array_unique([
            $fallback,
            ...array_keys(config('app.locales')),
        ]));

        if (! $request->header('Accept-Language')) {
            return $fallback;
        }

        $preferred = $request->getPreferredLanguage($supported);

        return in_array($preferred, $supported, true) ? $preferred : $fallback;
    }
}
