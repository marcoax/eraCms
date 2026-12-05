@php($isImage = $properties['mediaType'] == 'Img')

<div class="grid grid-cols-12 gap-x-6 mb-3">
    <div class="col-span-12 sm:col-span-3 lg:col-span-2 sm:flex sm:flex-col sm:items-end sm:justify-center sm:text-right">
        {{-- Uploads show the hint in the dropzone; croppers keep the label popover. --}}
        @include('admin.inputs.label', ['properties' => isset($properties['cropper']) ? $properties : [...$properties, 'hint' => '']])
    </div>
    <div class="col-span-12 sm:col-span-9 lg:col-span-10 min-w-0">
        <x-admin.form.media-field>
            @if ($value != '')
                <x-slot:saved>
                    <x-admin.form.saved-file
                        :id="'box_'.$key.'_'.$model->id"
                        :name="$value"
                        :thumbnail="$isImage ? era_image_url($value, config('eraCms.image.admin'), data_get($properties, 'folder')) : null"
                        :view-url="$isImage
                            ? era_image_url($value, config('eraCms.image.medium'), data_get($properties, 'folder'))
                            : route('file_view', [strtolower(Str::plural(class_basename($model))), $model->id, $key])"
                        :delete-key="$key"
                        :delete-id="$model->id"
                        :locale="$locale"
                    />
                </x-slot:saved>
            @endif
            {!! $form_element !!}
        </x-admin.form.media-field>
    </div>
</div>
