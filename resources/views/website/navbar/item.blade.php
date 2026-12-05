<li @class(['nav-item', $page->slug, 'nav-item-featured' => $page->is_featured_in_menu])>
    <a class="nav-link {{ $active }} nav-default-link" href="{{ $page->nav_link }}" title="{{ $page->alt_seo_title }}">
        {{ $page->nav_title }}
    </a>
</li>
