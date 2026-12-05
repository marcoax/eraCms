@foreach ($socials as $_social)
    <li class="nav-item nav-social">
        <a
            class="nav-link inline-flex min-h-11 items-center gap-2 no-underline hover:text-accent"
            href="{{ $_social->linkHref() }}"
            title="{{ $_social->title }}"
            @if ($_social->opensInNewTab()) target="_blank" @endif
        >
            <x-ui.icon :name="$_social->icon" variant="brands" />
            <span>{{ $_social->title }}</span>
        </a>
    </li>
@endforeach
