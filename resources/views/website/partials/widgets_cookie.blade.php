@if (! isset($_COOKIE['euCookie']))
    <div id="cookie-notice" class="cookie-notice bg-secondary text-primary text-sm">
        <div class="cookie-notice-wrapper flex flex-wrap items-center justify-center gap-4 px-4 py-4 md:gap-0">
            <div class="cookie-notice-message">{!! trans('website.message.cookie') !!}<br /></div>
            <div class="cookie-notice-action">
                <a
                    href="{{ page_permalink_by_id(20) }}"
                    class="btn btn-accent lightbox-iframe"
                    title="{{ trans('website.cookie') }}"
                >
                    {!! trans('website.message.cookie_more_info') !!}
                </a>
                <a id="cookie-accept" href="#" class="btn btn-primary">
                    {!! trans('website.message.cookie_accept') !!}
                </a>
            </div>
        </div>
    </div>
    <script src="{{ asset('website/js/eraCmsCookieEu.js') }}"></script>
    <script>

        window.addEventListener('DOMContentLoaded', function() {
          MaCookieEu(document.getElementById('cookie-notice'), {
                position        : "bottom",
                cookie_name     : "euCookie",
                background      : "#1A171E",
                delete          : true,
                @if (env('APP_HTTPS'))
                secure			: false
                @endif
            });
        });
    </script>
@endif
