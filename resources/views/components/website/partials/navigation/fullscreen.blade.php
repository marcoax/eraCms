@php
    $article = $article ?? null;
    $locale_article = $locale_article ?? $article;
@endphp
<x-website.partials.navigation.overlay_menu :article="$article" :locale_article="$locale_article" />
<nav id="main-bar" @class(['navbar site-header fixed top-0 left-0 z-50 w-full bg-page text-surface-inverse', 'home' => $article?->slug === 'home'])>
    <div class="mx-auto flex h-(--navbar-height-mobile) w-full max-w-[1320px] items-center justify-between gap-6 px-4 md:px-6 lg:h-(--navbar-height)">
        <x-website.partials.navigation.logo-double />
        <div class="flex items-center gap-2.5">
            <div class="hidden items-center gap-2.5 md:flex">
                <x-website.partials.navigation.langSelector :article="$locale_article" class="nav-lang" />
                <x-website.partials.navigation.authBar class="nav-pill-outline" />
            </div>
            <div id="navbar-cart">{!! HtmlMenu::getStoreLinks() !!}</div>
            <x-website.partials.navigation.hamburger.icon />
        </div>
    </div>
</nav>

@once
    @push('scripts')
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => initOverlayMenu());
        </script>
    @endpush
@endonce
