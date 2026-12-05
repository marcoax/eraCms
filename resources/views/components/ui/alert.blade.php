<div {{ $attributes->merge(["class" => "alert"]) }} role="alert">
    @if (Str::of($attributes['class'])->contains('dismissible'))
        <button type="button" class="btn-close" data-alert-dismiss aria-label="Close"></button>
    @endif
    {{ $slot }}
</div>
