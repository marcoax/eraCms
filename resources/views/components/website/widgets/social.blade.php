<ul class="footer-social flex content-end items-center gap-3">
    <span class="hidden md:inline-block">{!! trans('website.follow_us') !!}</span>
    @foreach ($socials as $social)
        <li>
            <a href="{{ $social->linkHref() }}" title="{{ $social->title }}" aria-label="{{ $social->title }}" @if ($social->opensInNewTab()) target="_blank" @endif>
                @if ($social->hasStackedIcon())
                    <x-ui.icon :name="$social->icon" set="fa" variant="brands" />
                @else
                    <span class="fa-stack">
                        <i class="fa fa-circle fa-stack-2x"></i>
                        <x-ui.icon :name="$social->icon" set="fa" variant="brands" class="fa-stack-1x fa-inverse" />
                    </span>
                @endif
            </a>
        </li>
    @endforeach
</ul>
