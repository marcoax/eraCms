<a
    {{ $attributes->merge(['class' => 'document-list-item']) }}
    href="{{ ma_get_doc_from_repository($item->file_name) }}"
    target="_new"
>
    <span class="document-list-item__badge" aria-hidden="true">
        @if ($item->fileExtension() !== null)
            {{ $item->fileExtension() }}
        @else
            <i class="fa-solid fa-download"></i>
        @endif
    </span>
    <span class="flex min-w-0 flex-col gap-1">
        <span class="font-medium">{{ $item->title }}</span>
        @if ($item->description)
            <span class="text-sm text-ink-700">{{ $item->description }}</span>
        @endif
    </span>
</a>
