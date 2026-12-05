@if ($sectionConfig->showMediaImages())
    <section id="imagesList" class="media-section">
        <h2 class="media-section-title">{!! trans('admin.message.media_image_gallery') !!}</h2>
        <ul
            class="media-gallery"
            id="simpleGallery"
            data-publication-url="{{ route('admin.api.image_publication', ['section' => $sectionConfig->section, 'id' => $article->id]) }}"
            data-refresh-url="{{ route('admin.api.media_gallery', ['section' => $sectionConfig->section, 'id' => $article->id, 'mediaType' => 'images']) }}"
            data-sort-url="{{ route('admin.api.media_sort', ['section' => $sectionConfig->section, 'id' => $article->id, 'mediaType' => 'images']) }}"
        >
            @include('admin.helper.images_list_gallery')
        </ul>
    </section>
@endif

<the-modal-view
  :config="{{json_encode((new App\eraCms\Admin\Helpers\AdminModalDataMapper(getModelFromString('media')))->mapper())}}"
  :modal-config="{{ json_encode(App\eraCms\Domain\Admin\AdminSectionConfig::forSection('media')->forModal()) }}"
  :reload-page="false"
  attached-to-record="{{ $article->id }}"
>
</the-modal-view>
