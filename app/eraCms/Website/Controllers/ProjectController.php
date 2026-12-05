<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Project\ProjectViewModel;

class ProjectController extends PagesController
{
    public function index()
    {
        $slug = $this->resolvePageSlug();

        return new ProjectViewModel($slug)->handle('');
    }

    public function show($project)
    {
        $slug = collect(request()->segments())->filter(fn ($value) => $value !== $project)->last();

        return new ProjectViewModel($slug)->handle($project);
    }

    public function resolvePageSlug()
    {
        return array_last(request()->segments());
    }
}
