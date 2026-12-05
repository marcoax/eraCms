<?php

namespace App\eraCms\Admin\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AdminApiDocsController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.api-docs');
    }
}
