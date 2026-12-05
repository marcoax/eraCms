@forelse ($article->media()->where('collection_name', 'images')->orderBy('sort')->get() as $media)
    <li id="box_media_{{ $media->id }}" class="media-tile" data-media-category="{{ $media->media_category_id ?: '' }}">
        <div class="relative aspect-square">
            <admin-image-preview
                src="{{ era_image_url($media->file_name, config('eraCms.image.medium')) }}"
                thumbnail="{{ era_image_url($media->file_name, config('eraCms.image.admin')) }}"
                tile
                title="{{ $media->title ?: $media->file_name }}"
                label="{{ trans('admin.label.preview') }}"
                close-label="{{ trans('website.close') }}"
            ></admin-image-preview>
            <span class="media-drag-handle absolute top-1.5 left-1.5" data-role="drag-media" title="{{ trans('admin.media.drag_to_reorder') }}">
                <x-ui.icon name="grip-vertical" />
            </span>
        </div>
        <div class="flex min-w-0 flex-col gap-0.5 px-0.5">
            <div id="box_media_{{ $media->id }}_text" class="min-h-5 truncate text-sm font-medium">
                @if ($media->title != $media->file_name)
                    {{ $media->title }}
                @endif
            </div>
            <div id="box_media_{{ $media->id }}_category" class="min-h-4 truncate text-xs text-muted-foreground">
                {{ ($media->media_category)? $media->media_category->title: '' }}
            </div>
        </div>
        <div class="media-publication">
            <span id="media_{{ $media->id }}_publication_label">{{ trans('admin.media.published') }}</span>
            <button
                type="button"
                role="switch"
                class="list-switch"
                data-role="publish-media"
                data-media-id="{{ $media->id }}"
                aria-labelledby="media_{{ $media->id }}_publication_label"
                aria-checked="{{ $media->is_active ? 'true' : 'false' }}"
            ></button>
        </div>
        @include('admin.helper.media_actions', ['url' => era_image_url($media->file_name, config('eraCms.image.medium'))])
    </li>
@empty
    <li class="sort-disabled media-empty">
        <x-ui.icon name="images" class="text-2xl" />
        {{ trans('admin.media.no_images') }}
    </li>
@endforelse
<li class="sort-disabled media-empty" data-media-filter-empty hidden>
    <x-ui.icon name="images" class="text-2xl" />
    {{ trans('admin.media.no_category_matches') }}
</li>
