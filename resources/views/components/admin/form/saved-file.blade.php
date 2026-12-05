{{--
    The file a field already stores: thumbnail or document icon, name, view and delete. With a `thumbnail` the
    file is an image, previewed in a dialog from both the thumbnail and the eye; otherwise `viewUrl` opens in a
    new tab. `id` is the box `deleteImage()` hides; the `data-saved-file-*` hooks let a script swap the file.
--}}
@props([
    'id',
    'name',
    'viewUrl',
    'deleteKey' => null,
    'deleteId' => null,
    'thumbnail' => null,
    'locale' => '',
])
<div id="{{ $id }}" {{ $attributes->merge(['class' => 'media-field-saved']) }}>
    <span data-saved-file-image="thumbnail" class="contents">
        @if ($thumbnail)
            <admin-image-preview
                src="{{ $viewUrl }}"
                thumbnail="{{ $thumbnail }}"
                title="{{ $name }}"
                label="{{ trans('admin.label.view') }}"
                close-label="{{ trans('website.close') }}"
            ></admin-image-preview>
        @endif
    </span>
    <span
        data-saved-file-icon
        class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-accent text-primary"
        aria-hidden="true"
        @if ($thumbnail) hidden @endif
    >
        <x-ui.icon name="file-lines" />
    </span>
    <div data-saved-file-name class="min-w-0 flex-1 truncate font-medium">{{ $name }}</div>
    <div class="media-actions">
        <span data-saved-file-image="view" class="contents">
            @if ($thumbnail)
                <admin-image-preview
                    src="{{ $viewUrl }}"
                    title="{{ $name }}"
                    label="{{ trans('admin.label.view') }}"
                    close-label="{{ trans('website.close') }}"
                ></admin-image-preview>
            @endif
        </span>
        <a
            data-saved-file-doc
            href="{{ $thumbnail ? '' : $viewUrl }}"
            target="_blank"
            aria-label="{{ trans('admin.label.view') }}"
            @if ($thumbnail) hidden @endif
        >
            <x-ui.icon name="eye" />
        </a>
        @if ($deleteKey)
            @include('admin.inputs.delete_button', ['key' => $deleteKey, 'id' => $deleteId, 'locale' => $locale])
        @endif
    </div>
</div>
