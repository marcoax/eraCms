<li class="menu-item menu-item-has-children overlay-menu-item flex flex-wrap items-baseline gap-x-4 md:gap-x-7">
    <a id="dd_{{ $page->slug }}" title="{{ $page->alt_seo_title }}" class="overlay-menu-link {{ $active }}" href="{{ $page->nav_link }}">{{ $page->nav_title }}</a>
    <button
        class="overlay-dropdown-opener nav-circle nav-circle-ghost-light group self-center font-mono text-lg"
        type="button"
        aria-controls="overlay_sub_{{ $page->slug }}"
        aria-expanded="{{ $active ? 'true' : 'false' }}"
        aria-label="{{ $page->nav_title }}"
    >
        <span class="group-aria-expanded:hidden" aria-hidden="true">+</span>
        <span class="hidden group-aria-expanded:inline" aria-hidden="true">−</span>
    </button>
    <ul
        id="overlay_sub_{{ $page->slug }}"
        class="sub-menu flex basis-full flex-col pl-[38px] md:absolute md:top-1/2 md:right-0 md:w-[300px] md:-translate-y-1/2 md:gap-0 md:border-l md:border-ink-850 md:pl-10"
        @unless ($active) hidden @endunless
    >
        <li class="overlay-menu-eyebrow mb-2 hidden font-mono text-xs tracking-[.12em] text-ink-500 uppercase md:block" data-title="{{ $page->nav_title }}" aria-hidden="true"></li>
        @foreach ($children as $child)
            <li @class(['menu-item', 'active' => $child->id === $currentPageId])>
                <a
                    @class(['overlay-menu-sub-link', 'active' => $child->id === $currentPageId])
                    href="{{ $child->nav_link }}"
                    title="{{ $child->alt_seo_title }}"
                >{{ $child->nav_title }}</a>
            </li>
        @endforeach
        <li>
            <a class="overlay-menu-sub-link" href="{{ $page->nav_link }}">{{ trans('website.see_all') }} →</a>
        </li>
    </ul>
</li>
