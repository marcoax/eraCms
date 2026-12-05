@php
    $article = $article ?? null;
    $locale_article = $locale_article ?? $article;
@endphp
<nav id="main-bar" @class(['navbar slide-menu site-header fixed top-0 z-50 w-full bg-page text-surface-inverse', 'home' => $article?->slug === 'home'])>
    <div class="mx-auto flex h-(--navbar-height-mobile) w-full max-w-[1320px] items-center justify-between gap-6 px-4 md:px-6 lg:h-(--navbar-height)">
        <x-website.partials.navigation.logo-double />
        <div class="flex items-center gap-2.5">
            <x-website.partials.navigation.lang.plain class="nav-lang hidden md:flex" :article="$locale_article" />
            <x-website.partials.navigation.auth.plain class="nav-pill-outline hidden md:inline-flex" />
            <div id="navbar-cart">{!! HtmlMenu::getStoreLinks() !!}</div>
            <x-website.partials.navigation.hamburger.slide />
        </div>
    </div>
    <div id="slide-menu-panel" class="slide-menu-panel fixed inset-0 z-[2001]" hidden>
        <div class="slide-menu-backdrop absolute inset-0 bg-backdrop" data-slide-menu-close></div>
        <div
            class="slide-menu-drawer absolute top-2 right-2 bottom-2 left-10 flex flex-col overflow-y-auto rounded-card bg-surface px-6 pt-4 pb-6 text-surface-foreground md:top-3 md:right-3 md:bottom-3 md:left-auto md:w-[480px] md:px-8 md:pt-6 md:pb-7"
            role="dialog"
            aria-modal="true"
            aria-label="{{ trans('website.menu') }}"
        >
            <div class="flex items-center justify-between">
                <span class="font-mono text-[11px] tracking-[.12em] text-ink-600 uppercase md:text-xs">{{ trans('website.menu') }}</span>
                <x-website.partials.navigation.close-button data-slide-menu-close />
            </div>
            <ul class="mt-4 flex flex-col md:mt-7">
                {!! HtmlMenu::getArticlesLinks($article) !!}
            </ul>
            <div class="mt-auto flex flex-col gap-3 pt-8 md:gap-4">
                <div class="flex gap-2">
                    <x-website.partials.navigation.auth.plain class="nav-pill-solid flex-1" />
                    <x-website.partials.navigation.cart-link class="nav-pill-outline hidden flex-1 font-sans text-[15px] font-medium tracking-normal normal-case md:inline-flex" />
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-4">
                    <x-website.partials.navigation.lang.plain class="nav-lang-pills" :article="$locale_article" />
                    <ul class="flex flex-wrap gap-x-4 font-mono text-xs uppercase">
                        {!! HtmlMenu::getSocial() !!}
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

@once
    @push('scripts')
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => initSlideMenu());
        </script>
    @endpush
@endonce
