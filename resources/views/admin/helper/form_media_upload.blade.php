<div class="flex flex-col gap-4">
    @include('admin.helper.media_category')
    <input
        id="file_upload_media"
        type="file"
        data-admin-media-upload
        data-record-id="{{ $article->getKey() }}"
        data-section="{{ $sectionConfig->section }}"
        accept="{{ $mediaUploadAccept }}"
        data-texts='@json($mediaUploadTexts)'
    />
</div>
