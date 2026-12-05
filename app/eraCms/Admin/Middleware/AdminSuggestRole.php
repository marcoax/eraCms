<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Domain\Admin\AdminSectionContext;
use Illuminate\Http\Request;

class AdminSuggestRole extends AdminRole
{
    protected function resolveContext(Request $request): ?AdminSectionContext
    {
        return AdminSectionContext::fromSectionParameter($request);
    }
}
