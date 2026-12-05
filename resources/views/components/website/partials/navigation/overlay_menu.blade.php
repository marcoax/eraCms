@props(['article' => null, 'locale_article' => null])
<div
    id="overlay-menu"
    class="overlay-menu fixed inset-0 z-[3000] flex flex-col overflow-y-auto px-5 pt-3 pb-6 text-surface-inverse-foreground md:px-[60px] md:pt-5 md:pb-10"
    role="dialog"
    aria-modal="true"
    aria-label="{{ trans('website.menu') }}"
    hidden
>
    <div class="flex items-center justify-between gap-6">
        <a class="navbar-brand" href="{{ url_locale('/') }}">
            <img
                src="{{ asset(config('eraCms.admin.path.assets').'/website/images/logo-white.svg') }}"
                alt="{{ config('eraCms.website.option.app.name') }}"
                class="h-(--navbar-height-logo-mobile) w-auto max-w-full lg:h-(--navbar-height-logo)"
            />
        </a>
        <div class="flex items-center gap-2.5">
            <x-website.partials.navigation.lang.plain class="nav-lang-pills nav-lang-dark hidden md:flex" :article="$locale_article ?? $article" />
            <x-website.partials.navigation.close-button class="nav-circle-ghost-light" data-overlay-menu-close />
        </div>
    </div>
    <nav class="relative mt-6 flex flex-1 items-center py-6" aria-label="{{ trans('website.menu') }}">
        <ul class="overlay-menu-list flex w-full flex-col gap-0.5 md:gap-1 md:pr-[380px]">
            {!! HtmlMenu::getArticlesLinks($article) !!}
        </ul>
    </nav>
    <div class="flex flex-col gap-3.5 border-t border-ink-850 pt-5 md:flex-row md:items-center md:justify-between md:pt-6">
        <div class="flex gap-2 md:gap-2.5">
            <x-website.partials.navigation.auth.plain class="nav-pill-light flex-1 md:flex-none" />
            <x-website.partials.navigation.cart-link class="nav-pill-ghost-light hidden md:inline-flex" />
            <x-website.partials.navigation.lang.plain class="nav-lang nav-lang-dark md:hidden" :article="$locale_article ?? $article" />
        </div>
        <ul class="flex flex-wrap gap-x-5 font-mono text-xs text-ink-350 uppercase md:gap-x-6 md:text-[13px]">
            {!! HtmlMenu::getSocial() !!}
        </ul>
    </div>
</div>
