@use('App\eraCms\Domain\Website\Capability')
@extends('website.app')
@section('content')
    <div class="page-generic">
        <div class="contact-map-wrap">
            <div id="map"></div>
        </div>
        <section class="contact-section">
            <address class="contact-address">
                <h1 class="page-title">{{ $article?->title }}</h1>
                <div class="contact-address__name">
                    <strong>{{ config('eraCms.website.option.app.name') }}</strong>
                    <span>{{ config('eraCms.website.option.app.address') }}</span>
                    <span>{{ config('eraCms.website.option.app.locality') }}</span>
                </div>
                <dl class="contact-address__list">
                    @if (config('eraCms.website.option.app.phone'))
                        <a href="tel:{{ config('eraCms.website.option.app.phone') }}">
                            <dt>Tel</dt>
                            <dd>{{ config('eraCms.website.option.app.phone') }}</dd>
                        </a>
                    @endif
                    @if (config('eraCms.website.option.app.fax'))
                        <div>
                            <dt>Fax</dt>
                            <dd>{{ config('eraCms.website.option.app.fax') }}</dd>
                        </div>
                    @endif
                    @if (config('eraCms.website.option.app.email'))
                        <a href="mailto:{{ config('eraCms.website.option.app.email') }}">
                            <dt>Email</dt>
                            <dd>{{ config('eraCms.website.option.app.email') }}</dd>
                        </a>
                    @endif
                </dl>
            </address>
            @if (Capability::ContactForm->enabled())
                @include('website.form.contact')
            @elseif ($article)
                <div class="contact-body page-prose">
                    <h2>{{ $article->title }}</h2>
                    <x-website.partials.page-body :description="$article->description" />
                </div>
            @endif
        </section>
    </div>
@endsection
@section('footerjs')
    @parent
    <script
        type="text/javascript"
        src="https://maps.googleapis.com/maps/api/js?key={{ EraFeatures::getSetting('GMAPS_KEY') }}"
    ></script>
    <script type="text/javascript">
        var marker_config = @if(count($locations))  @json($locations)
            @else($locations)
        [
            [
                '{!! config('eraCms.website.option.app.name')!!}',	//title
                {{ EraFeatures::getSetting('LAT') }},	// lat
                {{ EraFeatures::getSetting('LNG') }},	// lng
                '{{asset(config('eraCms.admin.path.assets').'website/images/map_marker.png')}}',	// icon image
                "<div class='mapPop'><b>{!! config('eraCms.website.option.app.name')!!}</b><br>{!! config('eraCms.website.option.app.address')!!}<br>{!! config('eraCms.website.option.app.locality')!!}<br></div>", //popup window content
            ]
        ];
        @endif;

        var gmap_config = {
            mapElement: 'map',
            zoomLevel: 12,
            mapStyles: [],
            marker_config: marker_config,
        };
        document.addEventListener('DOMContentLoaded', function () {
            gMap.init();
        });
    </script>
@endsection
