@if ($doc->doc)
    <a target="_new" {{ $attributes->merge(['class' => 'download ']) }} href="{{ $doc->getDocUrl() }}"
        ><i class="fa fa-download" aria-hidden="true"></i> {!! trans("website.download") !!}
    </a>
@endif
