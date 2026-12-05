<?php

namespace App\View\Components\Website\News;

use App\Models\News;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Class Sidebar.
 */
class Sidebar extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.website.news.sidebar');
    }

    /**
     * @return mixed
     */
    public function getLatestPost($limit)
    {
        return News::LatestPublished($limit)->get();
    }

    public function listUrl(): string
    {
        return News::listUrl();
    }
}
