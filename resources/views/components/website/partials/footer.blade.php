@use('App\eraCms\Domain\Website\Capability')
<footer class="w-full border-t border-ink-150 bg-transparent font-mono text-sm text-primary">
    <div class="mx-auto flex w-full max-w-[1320px] flex-col gap-6 px-5 py-8 max-sm:pb-20 md:gap-10 md:px-6 md:py-14">
        <div class="footer-widgets flex flex-col gap-6 md:flex-row md:items-center md:justify-between md:gap-10">
            @if (Capability::Newsletter->enabled())
                <div class="footer-newsletter w-full md:w-auto">
                    <x-website.widgets.newsletter />
                </div>
            @endif
            <div class="footer-social md:ml-auto">
                <x-website.widgets.social />
            </div>
        </div>
        @if ($menuColumns)
            <div class="footer-menus grid grid-cols-2 gap-6 md:flex md:gap-16">
                @foreach ($menuColumns as $column)
                    <nav class="footer-menu-{{ $column['key'] }} flex flex-col gap-3" aria-labelledby="footer-menu-{{ $column['key'] }}-title">
                        <p id="footer-menu-{{ $column['key'] }}-title" class="m-0 text-xs tracking-[.12em] text-ink-600 uppercase">{{ $column['title'] }}</p>
                        <ul class="m-0 flex list-none flex-col gap-2 p-0">
                            @foreach ($column['pages'] as $page)
                                <li><a href="{{ $page->nav_link }}" class="hover:text-accent">{{ $page->nav_title }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>
        @endif
        <div class="footer-info flex flex-col gap-4 border-t border-ink-100 pt-6 text-xs leading-relaxed text-ink-600 md:flex-row md:items-end md:justify-between md:gap-10">
            <div class="footer-address flex flex-col gap-3">
                <div class="font-display text-2xl font-extrabold text-primary md:text-[28px]">{{ config('eraCms.website.option.app.name') }}</div>
                <div>
                    &copy; <?php echo date('Y'); ?> {{ config('eraCms.website.option.app.legal') }} - Ver. {{ App::VERSION() }}
                    <br />
                    {{ config('eraCms.website.option.app.address') }} - {{ config('eraCms.website.option.app.locality') }} -
                    P.IVA {{ config('eraCms.website.option.app.vat') }}<br />
                    Tel: {{ config('eraCms.website.option.app.phone') }} - Fax: {{ config('eraCms.website.option.app.fax') }} -
                    <a href="mailto:{{ config('eraCms.website.option.app.email') }}" class="hover:text-accent">{{ config('eraCms.website.option.app.email') }}</a>
                </div>
            </div>
            <div class="footer-legal md:text-end">
                <x-website.partials.privacy-links :get-privacy-permalink="$getPrivacyPermalink" />
                |
                <a href="{{ EraFeatures::getSetting('credits_url') }}" target="_blank" class="hover:text-accent">Credits</a>
            </div>
        </div>
    </div>
    <x-website.widgets.footer_contact></x-website.widgets.footer_contact>
</footer>
