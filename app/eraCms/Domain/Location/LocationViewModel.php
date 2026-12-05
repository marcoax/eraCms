<?php

namespace App\eraCms\Domain\Location;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Location;

class LocationViewModel extends WebsiteViewModel
{
    public function index()
    {
        $article = $this->getCurrentPage();
        $locations = Location::published()->orderBy('sort')->get();
        PageMeta::apply($article);

        return view('website.location.index', ['article' => $article, 'locations' => $locations]);
    }

    public function show(string $slug)
    {
        $location = Location::findBySlug($slug, app()->getLocale());
        $locations = collect(Location::published()->orderBy('sort')->pluck('id'));
        $curItem = array_search($location->id, $locations->toArray());
        $nextId = (isset($locations[$curItem + 1])) ? $locations[$curItem + 1] : $locations->first();
        $prevId = (isset($locations[$curItem - 1])) ? $locations[$curItem - 1] : $locations->last();
        $next = Location::find($nextId);
        $prev = Location::find($prevId);

        $article = $this->getCurrentPage();
        PageMeta::apply($location);
        $locale_article = $location;

        return view('website.location.single', compact('article', 'location', 'locale_article', 'next', 'prev'));
    }
}
