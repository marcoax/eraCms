<?php

namespace App\View\Components\Website\Courses;

use App\Models\Course;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class Index extends Component
{
    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return view('components.website.courses.index');
    }

    public function upcomingCourses(): Collection
    {
        return Course::upcoming()->get();
    }
}
