{{-- One card per upload field: the uploader above, the optional `saved` slot (an <x-admin.form.saved-file>) below. --}}
@props(['saved' => null])
<div {{ $attributes->merge(['class' => 'media-field']) }}>
    {{ $slot }}
    {{ $saved }}
</div>
