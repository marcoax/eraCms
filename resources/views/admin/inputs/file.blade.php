{{-- Server destination uploads at once and keeps the stored name in the hidden field; form destination posts the file on submit. --}}
@php($destination = \App\eraCms\Admin\Dictionary\UploadDestination::of($properties))
@if ($destination === \App\eraCms\Admin\Dictionary\UploadDestination::Server)
    <input name="{{ $key }}" type="hidden" value="{{ $value }}" />
@endif
<input
    {{ $control->merge(['id' => 'file_upload_'.$key]) }}
    type="file"
    accept="{{ $accept }}"
    data-admin-single-upload
    data-destination="{{ $destination->value }}"
    data-key="{{ $key }}"
    data-model="{{ class_basename($model) }}"
    data-record-id="{{ $model->getKey() }}"
    data-texts='@json($properties['uploadTexts'])'
/>
