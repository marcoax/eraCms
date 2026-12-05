<?php

namespace App\eraCms\Domain\Website\Decorator;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Website\NavigationMenuType;
use App\Models\Social;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;

class HtmlMenu
{
    public static function getArticlesLinks($current_page): string
    {
        return match (new NavigationMenu()->type()) {
            NavigationMenuType::Default => HtmlItemMenu::getItemLinks($current_page),
            NavigationMenuType::Slide => HtmlSlideMenu::getItemLinks($current_page),
            NavigationMenuType::Fullscreen => HtmlOverlayMenu::getItemLinks($current_page),
        };
    }

    public static function getAuthLinks(): Factory|\Illuminate\Contracts\View\View|View
    {
        return view('website.navbar.auth');
    }

    public static function getStoreLinks()
    {
        if (StoreFeatures::isStoreEnabled()) {
            return view('website.navbar.store');
        }
    }

    public static function getSocial(): Factory|\Illuminate\Contracts\View\View|View
    {
        $socials = Social::getSocialList();

        return view('website.navbar.social', compact('socials'));
    }

    public static function getBeforeNavbar(): Factory|\Illuminate\Contracts\View\View|View
    {
        return view('website.navbar.before');
    }

    public static function getAfterNavbar(): Factory|\Illuminate\Contracts\View\View|View
    {
        return view('website.navbar.after');
    }
}
