@extends('admin.master')
@section('title', $sectionConfig->label())
@section('content')
    <main id="main-list" class="px-page pb-12">
        <admin-list-shell data-url="{{ $dataUrl }}" label="{{ $sectionConfig->label() }}">
            <template #modal="{ saved }">
                <the-modal-view
                    :on-saved="saved"
                    :config="{{ json_encode(new App\eraCms\Admin\Helpers\AdminModalDataMapper(getModelFromString($sectionConfig->modelName()))->mapper()) }}"
                    :modal-config="{{ json_encode($sectionConfig->forModal()) }}"
                >
                </the-modal-view>
            </template>
        </admin-list-shell>
    </main>
@endsection
