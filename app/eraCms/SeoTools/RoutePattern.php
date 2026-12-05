<?php

namespace App\eraCms\SeoTools;

/**
 * The public path of one content type, in one locale.
 *
 * The patterns live in `resources/lang/{locale}/routes.php` and are shared with
 * `routes/frontend/index.php`, which registers them through
 * `LaravelLocalization::transRoute()`. Reading them in one place keeps the URL a
 * permalink writes and the URL the router accepts spelled the same way.
 */
class RoutePattern
{
    /**
     * @param  array<string, string|null>  $replacements  placeholder name => value
     *
     * @throws MissingRoutePatternException when no locale defines the key
     */
    public static function resolve(string $key, string $locale, array $replacements = []): string
    {
        $pattern = trans('routes.'.$key, [], $locale);

        if (! is_string($pattern) || $pattern === 'routes.'.$key) {
            throw new MissingRoutePatternException($key, $locale);
        }

        foreach ($replacements as $name => $value) {
            $pattern = (string) preg_replace('/\{'.preg_quote($name, '/').'\??\}/', (string) $value, $pattern);
        }

        return trim($pattern, '/');
    }
}
