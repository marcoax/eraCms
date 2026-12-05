<input
    {{ $control->merge(['id' => 'cropper-upload-'.$key]) }}
    type="file"
    accept="{{ $accept }}"
    data-admin-cropper="{{ $key }}"
    data-config='@json($properties['config'])'
    data-texts='@json($properties['uploadTexts'])'
/>
<p id="cropper-error-{{ $key }}" role="alert" class="text-destructive empty:hidden"></p>
<div id="cropper-toolbar-{{ $key }}" class="my-[0.5em] flex flex-wrap gap-[5px] [&>button]:flex-1" hidden>
    <button type="button" class="btn btn-outline" id="cropper-zoom-in-{{ $key }}">
        <x-ui.icon name="plus" />{{ trans('admin.cropper.zoom_in') }}
    </button>
    <button type="button" class="btn btn-outline" id="cropper-zoom-out-{{ $key }}">
        <x-ui.icon name="minus" />{{ trans('admin.cropper.zoom_out') }}
    </button>
    <admin-cropper-preview
        cropper-key="{{ $key }}"
        title="{{ trans('admin.cropper.preview') }}"
        close-label="{{ trans('website.close') }}"
    >
        <x-ui.icon name="eye" />{{ trans('admin.cropper.preview') }}
    </admin-cropper-preview>
</div>
<div class="max-h-[60vh] [&:not(:has(img[src]))]:hidden">
    <img id="cropper-container-{{ $key }}" class="w-full" />
</div>
<input id="cropper-data-{{ $key }}" name="{{ $key }}" type="hidden" autocomplete="off" />
<input id="cropper-filename-{{ $key }}" name="{{ $key }}-filename" type="hidden" autocomplete="off" />
