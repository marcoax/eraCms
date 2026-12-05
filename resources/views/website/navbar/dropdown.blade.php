<li>
    <button
        id="dd_{{ $page->slug }}"
        type="button"
        data-dropdown-toggle="dropdownNavbar_{{ $page->slug }}"
        aria-controls="dropdownNavbar_{{ $page->slug }}"
        aria-expanded="false"
        class="nav-item nav-default-link group {{ $active }}"
    >
        {{ $page->nav_title }}
        <span class="nav-default-sign group-aria-expanded:hidden" aria-hidden="true">+</span>
        <span class="hidden group-aria-expanded:inline" aria-hidden="true">−</span>
    </button>
    <div id="dropdownNavbar_{{ $page->slug }}" class="nav-default-panel hidden">
        <p class="mb-4 hidden font-mono text-[11px] tracking-[.12em] text-ink-600 uppercase md:block">{{ $page->nav_title }}</p>
        <ul class="flex flex-col md:grid md:grid-cols-2 md:gap-x-6 md:gap-y-1">
            @foreach ($children as $child)
                <li>
                    <a href="{{ $child->nav_link }}" title="{{ $child->alt_seo_title }}" @class(['nav-link-dropdown', 'active' => $child->id === $currentPageId])>
                        {{ $child->nav_title }}
                        <span class="hidden text-ink-300 md:inline" aria-hidden="true">→</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <a
            href="{{ $page->nav_link }}"
            class="inline-flex min-h-11 items-center font-mono text-xs uppercase no-underline hover:text-accent md:mt-3"
        >{{ trans('website.see_all') }} →</a>
    </div>
</li>
