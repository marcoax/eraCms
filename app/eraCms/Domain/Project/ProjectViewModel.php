<?php

namespace App\eraCms\Domain\Project;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\eraCms\Tools\PreviousNextItem;
use App\Models\Project;
use App\Models\Tag;

class ProjectViewModel extends WebsiteViewModel
{
    public function index()
    {
        $projects = Project::with(['tags', 'category'])->publicListing()->get();
        $article = $this->getCurrentPage();

        if ($article) {
            PageMeta::apply($article);
            $tags = Tag::whereHas('projects', function ($query) {
                $query->published();
            })->get()->sortBy('title');

            return view('website.projects.index', compact('article', 'projects', 'tags'));
        }

        return $this->handleMissingPage();
    }

    public function show(string $slug)
    {
        $project = Project::findBySlug($slug, app()->getLocale());
        $article = $this->getCurrentPage();

        if ($project) {
            $neighbours = PreviousNextItem::around($project, Project::publicListing()->get());
            $locale_article = $project;
            PageMeta::apply($project);

            return view('website.projects.single', compact('article', 'project', 'locale_article', 'neighbours'));
        }

        return $this->handleMissingPage();
    }
}
