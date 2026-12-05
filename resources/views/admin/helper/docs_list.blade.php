@forelse ($article->media()->where('collection_name', 'docs')->orderBy('sort')->get() as $media)
    <li id="box_media_{{ $media->id }}" class="media-doc-row" data-media-category="{{ $media->media_category_id ?: '' }}">
        <span class="media-drag-handle" data-role="drag-media" title="{{ trans('admin.media.drag_to_reorder') }}">
            <x-ui.icon name="grip-vertical" />
        </span>
        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-accent text-primary" aria-hidden="true">
            <x-ui.icon :name="$media->fileTypeIcon()" />
        </span>
        <div class="flex min-w-0 flex-1 flex-col">
            <div id="box_media_{{ $media->id }}_text" class="truncate font-medium">{{ $media->title ?: $media->file_name }}</div>
            <div class="truncate font-mono text-xs text-muted-foreground">{{ strtoupper(pathinfo($media->file_name, PATHINFO_EXTENSION)) }} · {{ $media->getFileSize() }}</div>
        </div>
        @include('admin.helper.media_actions', ['url' => ma_get_doc_from_repository($media->file_name)])
    </li>
@empty
    <li class="sort-disabled media-empty">
        <x-ui.icon name="file-lines" class="text-2xl" />
        {{ trans('admin.media.no_documents') }}
    </li>
@endforelse
<li class="sort-disabled media-empty" data-media-filter-empty hidden>
    <x-ui.icon name="file-lines" class="text-2xl" />
    {{ trans('admin.media.no_category_matches') }}
</li>
