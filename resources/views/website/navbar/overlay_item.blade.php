<li id="dd_{{ $page->slug }}" @class(['menu-item overlay-menu-item flex items-baseline gap-4 md:gap-7', $page->slug, 'nav-item-featured' => $page->is_featured_in_menu])>
    <a class="overlay-menu-link {{ $active }}" href="{{ $page->nav_link }}" title="{{ $page->alt_seo_title }}">{{ $page->nav_title }}</a>
</li>
