<div
    data-admin-map
    {{ $group }}
    data-lat="{{ data_get($model, $properties['config']['latField']) }}"
    data-lng="{{ data_get($model, $properties['config']['lngField']) }}"
    data-config='@json($properties['config'])'
    data-messages="{{ json_encode(trans('admin.map')) }}"
></div>

@section('footerjs')
    @parent
    <script
        type="text/javascript"
        src="https://maps.googleapis.com/maps/api/js?key={{ Setting::getOption('GMAPS_KEY') }}"
    ></script>
@endsection
