@if ($sectionConfig->showMediaDoc())
    <section id="docsList" class="media-section">
        <h2 class="media-section-title">{!! trans('admin.message.media_doc_gallery') !!}</h2>
        <ul
            class="media-doc-list"
            id="simpleDocGallery"
            data-refresh-url="{{ route('admin.api.media_gallery', ['section' => $sectionConfig->section, 'id' => $article->id, 'mediaType' => 'docs']) }}"
            data-sort-url="{{ route('admin.api.media_sort', ['section' => $sectionConfig->section, 'id' => $article->id, 'mediaType' => 'docs']) }}"
        >
            @include('admin.helper.docs_list')
        </ul>
    </section>
@endif
