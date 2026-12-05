<li>
    <button
        id="dd_{{ $page->slug }}"
        type="button"
        data-dropdown-toggle="dropdownNavbar_{{ $page->slug }}"
        aria-controls="dropdownNavbar_{{ $page->slug }}"
        aria-expanded="false"
        class="nav-item slide-menu-link group {{ $active }} w-full cursor-pointer justify-between text-left normal-case"
    >
        {{ $page->nav_title }}
        <span class="font-mono text-xl font-normal text-ink-400 group-aria-expanded:hidden md:text-[22px]" aria-hidden="true">+</span>
        <span class="hidden font-mono text-xl font-normal group-aria-expanded:inline md:text-[22px]" aria-hidden="true">−</span>
    </button>
    <ul id="dropdownNavbar_{{ $page->slug }}" class="hidden border-b border-ink-100 pt-1.5 pb-2.5 md:pt-2 md:pb-3 md:pl-1">
        @foreach ($children as $child)
            <li>
                <a
                    href="{{ $child->nav_link }}"
                    title="{{ $child->alt_seo_title }}"
                    @class(['slide-menu-sub-link nav-link-dropdown', 'active' => $child->id === $currentPageId])
                >
                    {{ $child->nav_title }}
                </a>
            </li>
        @endforeach
        <li>
            <a href="{{ $page->nav_link }}" class="slide-menu-sub-link">{{ trans('website.see_all') }} →</a>
        </li>
    </ul>
</li>
