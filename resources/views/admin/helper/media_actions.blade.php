<div class="media-actions">
    <button type="button" class="sm:hidden" data-role="move-media" data-direction="up" aria-label="{{ trans('admin.media.move_up') }}">
        <x-ui.icon name="arrow-up" />
    </button>
    <button type="button" class="sm:hidden" data-role="move-media" data-direction="down" aria-label="{{ trans('admin.media.move_down') }}">
        <x-ui.icon name="arrow-down" />
    </button>
    <modal-edit-button item-id="{{ $media->id }}" icon="fa-pen"></modal-edit-button>
    @if ($media->collection_name === 'images')
        <admin-image-preview
            src="{{ $url }}"
            title="{{ $media->title ?: $media->file_name }}"
            label="{{ trans('admin.label.preview') }}"
            close-label="{{ trans('website.close') }}"
        ></admin-image-preview>
    @else
        <a href="{{ $url }}" target="_blank" aria-label="{{ trans('admin.label.view') }}">
            <x-ui.icon name="eye" />
        </a>
    @endif
    <a
        href="#"
        aria-label="{{ trans('admin.label.delete') }}"
        data-role="delete-media"
        id="delete_media_{{ $media->id }}"
        data-record-id="{{ $media->model_id }}"
        data-media-id="{{ $media->id }}"
    >
        <x-ui.icon name="trash" />
    </a>
</div>
