<?php

namespace App\eraCms\Api\Admin\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;

/**
 * Opens the Admin API documentation pages to the operators who may hold API tokens: the others
 * could not call the API it documents. 403 like AdminProfileApiTokenRole, not a redirect.
 */
class AdminApiDocsAccess
{
    public function handle(Request $request, Closure $next): mixed
    {
        $operator = auth_user('admin');

        abort_unless($operator instanceof AdminUser && $operator->canHoldApiTokens(), 403);

        return $next($request);
    }
}
