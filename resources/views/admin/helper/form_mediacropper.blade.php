@use('App\eraCms\Tools\ValueObject\DataCropper')
@use('App\eraCms\Tools\Media\MediaUploadConstraints')

<input id="itemId" name="itemId" type="hidden" value="{!! $article->id !!}" />
<div class="flex flex-col gap-4">
    @include('admin.helper.media_category')
    <input
        id="cropper-upload-media"
        type="file"
        accept="{{ image_upload_accept() }}"
        data-admin-cropper="media"
        data-config='@json(DataCropper::clientConfig($cropperConfig->all()))'
        data-texts='@json(admin_upload_texts(MediaUploadConstraints::images()))'
    />
</div>
<div
    id="cropper-upload-status-media"
    class="flex flex-col gap-1.5 py-2 text-sm"
    data-uploading-caption="{{ trans('admin.cropper.uploading') }}"
    data-saving-caption="{{ trans('admin.cropper.saving') }}"
    role="status"
    hidden
>
    <span data-cropper-upload-filename class="truncate font-medium"></span>
    <progress class="media-upload-progress" max="100" value="0" aria-label="{{ trans('admin.cropper.uploading') }}"></progress>
    <span data-cropper-progress-caption class="text-muted-foreground tabular-nums"></span>
</div>
<p id="cropper-error-media" role="alert" class="text-destructive"></p>
<div id="cropper-toolbar-media" class="my-[0.5em] flex flex-wrap gap-[5px] [&>button]:flex-1" hidden>
    <button type="button" class="btn btn-outline" id="cropper-zoom-in-media" aria-label="{{ trans('admin.cropper.zoom_in') }}">
        <x-ui.icon name="plus" /><span class="hidden lg:inline-block">{{ trans('admin.cropper.zoom_in') }}</span>
    </button>
    <button type="button" class="btn btn-outline" id="cropper-zoom-out-media" aria-label="{{ trans('admin.cropper.zoom_out') }}">
        <x-ui.icon name="minus" /><span class="hidden lg:inline-block">{{ trans('admin.cropper.zoom_out') }}</span>
    </button>
    <admin-cropper-preview
        cropper-key="media"
        title="{{ trans('admin.cropper.preview') }}"
        close-label="{{ trans('website.close') }}"
    >
        <x-ui.icon name="eye" /><span class="hidden lg:inline-block">{{ trans('admin.cropper.preview') }}</span>
    </admin-cropper-preview>
    <button type="button" class="btn btn-primary btn-new" id="cropper-save-media" aria-label="{{ trans('admin.cropper.save') }}">
        <x-ui.icon name="save" /><span class="hidden lg:inline-block">{{ trans('admin.cropper.save') }}</span>
    </button>
</div>
<div class="max-h-[60vh] [&:not(:has(img[src]))]:hidden">
    <img id="cropper-container-media" class="w-full" />
</div>
<input id="cropper-data-media" name="media" type="hidden" autocomplete="off" />
<input id="cropper-filename-media" name="media-filename" type="hidden" autocomplete="off" />
