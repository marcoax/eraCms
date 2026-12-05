@inject('adminForm', 'App\eraCms\Admin\AdminForm')

<x-admin.form.form-component
    method="post"
    for="filemanager-edit-form"
    class="form-horizontal"
    action="{{ ma_get_admin_edit_file_manager_url($media) }}"
>
    {{ $adminForm->get($media) }}
    <hr />
    <div class="pt-3">
        <button type="submit" class="btn btn-primary w-full">
            <i class="fa fa-save"></i> {{ __('admin.label.save') }}
        </button>
    </div>
</x-admin.form.form-component>
