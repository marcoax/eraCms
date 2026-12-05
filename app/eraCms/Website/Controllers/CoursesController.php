<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Course\CourseViewModel;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CoursesController extends Controller
{
    /**
     * The page is the `Article` whose slug is the localized route segment,
     * so the route translation names it: `courses` in English, `corsi` in Italian.
     */
    public function __invoke(): View|RedirectResponse
    {
        return new CourseViewModel(__('routes.courses'))->index();
    }
}
