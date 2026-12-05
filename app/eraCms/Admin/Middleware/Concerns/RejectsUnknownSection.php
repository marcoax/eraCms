<?php

namespace App\eraCms\Admin\Middleware\Concerns;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * For the AdminRole middleware that answer JSON: a request whose section does not
 * resolve is a 404 before the role check, never the redirect AdminRole falls back to.
 */
trait RejectsUnknownSection
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($this->resolveContext($request) === null) {
            throw new NotFoundHttpException('Unknown section.');
        }

        return parent::handle($request, $next);
    }
}
