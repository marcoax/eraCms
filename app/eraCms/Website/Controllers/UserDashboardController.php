<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\SeoTools\PageMeta;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The reserved-area dashboard: the order list, or the profile when the store is off.
 */
class UserDashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (! StoreFeatures::isStoreEnabled()) {
            return redirect(url_locale(route('user.profile')));
        }

        $article = Article::findBySlug('dashboard', app()->getLocale());
        PageMeta::apply($article);

        return view('eracms_store::order.index', compact('article'));
    }
}
