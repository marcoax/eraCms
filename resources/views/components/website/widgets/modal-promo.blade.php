<x-website.ui.modal :model="$model" class="modalPromo modal-lg">
    <div class="modal-body text-center">
        <h5 class="mb-0">{{ $model->subtitle }}</h5>
        <h3 class="mb-0">{{ $model->title }}</h3>
        {!! $model->description !!}
        @if ($model->btn_title)
            <div class="modal-button my-10 block">
                <x-website.ui.button
                    :item="$model"
                    class="btn btn-accent transition delay-150 duration-300 ease-in-out hover:-translate-y-1 hover:scale-110"
                />
            </div>

        @endif
        @if ($model->image)
            <img
                class="modal-image h-auto w-full"
                src="{{ era_image_url($model->image, config('eraCms.image.medium'), $model->getMediaFolder()) }}"
                alt=""
            />
        @endif
    </div>
</x-website.ui.modal>
