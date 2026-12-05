<a
    {{ $attributes->merge(['class' => 'btn btn-social border-1 ']) }}
    href="{{ $getUrl() }}"
    class="btn btn-social btn-facebook"
>
    {{ $icon??'' }} {{ $getLabel() }}
</a>
