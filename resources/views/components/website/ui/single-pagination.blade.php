<section {!! $attributes->merge(['class' => 'single-pagination']) !!}>
    <div class="home-container flex w-full justify-between gap-3">
        <a href="{{ $prev->getPermalink() }}" class="btn-pill btn-pill-outline">← {{ __('website.paginator.previous') }}</a>
        <a href="{{ $next->getPermalink() }}" class="btn-pill btn-pill-outline">{{ __('website.paginator.next') }} →</a>
    </div>
</section>
