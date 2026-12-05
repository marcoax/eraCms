<input name="{{ $key }}" type="hidden" value="{{ $value }}" class=" form-control {{ $css_class }}" />
@php($selected = $value ? $media : null)
<x-admin.form.media-field :attributes="$group">
    @if ($canOpenLibrary)
    <div class="media-field-action">
        <button
            type="button"
            class="btn btn-outline filemanager-select"
            data-input="{{ $key }}"
            data-collection="{{ data_get($properties,'collection') }}"
            data-media-category-id="{{ data_get($properties,'media_category_id') }}"
        >
            <x-ui.icon name="upload" /> {{ trans('admin.label.upload_file') }}
        </button>
    </div>
    @endif
    <x-slot:saved>
        {{-- Always rendered: the File Manager modal fills it in when a media is inserted. --}}
        <x-admin.form.saved-file
            :id="'box_'.$key.'_'.$model->id"
            data-filemanager-preview="{{ $key }}"
            :hidden="! $selected"
            :name="$selected ? ($selected->title ?: $selected->file_name) : ''"
            :thumbnail="$selected?->collection_name == 'images' ? era_image_url($selected->file_name, ['w' => 128, 'h' => 128, 'q' => 60]) : null"
            :view-url="$selected?->url()"
            :delete-key="$model->id ? $key : null"
            :delete-id="$model->id"
            :locale="$locale"
        />
    </x-slot:saved>
</x-admin.form.media-field>
