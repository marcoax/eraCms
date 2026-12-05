@php
    $article = $article ?? null;
    $locale_article = $locale_article ?? $article;
@endphp
<nav class="site-header {{ $article->slug ?? '' }} fixed top-0 z-50 w-full bg-page text-surface-inverse">
    <div class="relative mx-auto flex h-16 max-w-[1320px] items-center justify-between gap-2.5 px-4 md:h-20 md:gap-6 md:px-6">
        <div class="max-md:me-auto">
            <x-website.partials.navigation.logo />
        </div>
        <x-website.partials.navigation.hamburger.default />
        <div
            id="navbar-dropdown"
            class="absolute inset-x-3 top-full z-50 hidden max-h-[calc(100dvh-80px)] overflow-y-auto rounded-card bg-surface px-5 pt-2 pb-5 shadow-menu-sm md:static md:flex md:max-h-none md:overflow-visible md:rounded-none md:bg-transparent md:p-0 md:shadow-none"
        >
            <ul class="flex flex-col md:flex-row md:items-center md:gap-1.5">
                {!! HtmlMenu::getArticlesLinks($article) !!}
            </ul>
            <div class="mt-5 flex gap-2 md:hidden">
                <x-website.partials.navigation.auth.plain class="nav-pill-solid flex-1" />
                <x-website.partials.navigation.lang.plain class="nav-lang" :article="$locale_article" />
            </div>
        </div>
        <div class="contents md:flex md:items-center md:gap-2.5">
            <div class="hidden md:flex">
                <x-website.partials.navigation.langSelector :article="$locale_article" class="nav-lang" />
            </div>
            <x-website.partials.navigation.auth.plain class="nav-pill-outline hidden md:inline-flex" />
            <div id="navbar-cart" class="max-md:empty:hidden">{!! HtmlMenu::getStoreLinks() !!}</div>
        </div>
    </div>
</nav>
