@if ($channels)
    <div {{ $attributes->merge(['class' => 'page-share']) }}>
        <span class="page-share__label">{{ trans('website.news.share_on') }}</span>
        @foreach ($channels as $channel)
            @if ($channel['url'])
                <a href="{{ $channel['url'] }}" title="{{ $channel['label'] }}" target="_blank" rel="noopener">
                    <i class="{{ $channel['icon'] }}" aria-hidden="true"></i>
                    <span class="sr-only">{{ $channel['label'] }}</span>
                </a>
            @else
                <button
                    type="button"
                    title="{{ $channel['label'] }}"
                    data-copy-link="{{ $permalink }}"
                    data-copied-label="{{ trans('website.share.link_copied') }}"
                    data-copy-unavailable-label="{{ trans('website.share.link_copy_unavailable') }}"
                >
                    <i class="{{ $channel['icon'] }}" aria-hidden="true"></i>
                    <span class="sr-only">{{ $channel['label'] }}</span>
                </button>
                <span class="page-share__status" role="status" aria-live="polite" data-copy-link-status></span>
            @endif
        @endforeach
    </div>
@endif
