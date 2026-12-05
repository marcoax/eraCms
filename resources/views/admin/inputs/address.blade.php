<div class="grid grid-cols-12 gap-x-6 mb-3">
    <div class="col-span-12 md:col-span-3 lg:col-span-7">
        <label class="form-label text-start">{{ trans('admin.label.street') }} <mark>*</mark></label>
        <input name="street" type="text" value="{{ $model->street }}" class="form-control" />
    </div>
    <div class="col-span-12 md:col-span-3 lg:col-span-2">
        <label class="form-label text-start">{{ trans('admin.label.number') }} <mark>*</mark></label>
        <input name="number" type="text" value="{{ $model->number }}" class="form-control" />
    </div>
    <div class="col-span-12 md:col-span-3 lg:col-span-3">
        <label class="form-label text-start">{{ trans('admin.label.zip_code') }} <mark>*</mark></label>
        <input name="zip_code" type="text" value="{{ $model->zip_code }}" class="form-control" />
    </div>
</div>
<div class="grid grid-cols-12 gap-x-6">
    <div class="col-span-12 md:col-span-7 lg:col-span-7">
        <label class="form-label text-start">{{ trans('admin.label.city') }} <mark>*</mark></label>
        <input name="city" type="text" value="{{ $model->city }}" class="form-control" />
    </div>
    <div class="col-span-12 md:col-span-5 lg:col-span-5">
        <label class="form-label text-start">{{ trans('admin.label.province') }} <mark>*</mark></label>
        <input name="province" type="text" value="{{ $model->province }}" class="form-control" />
    </div>
</div>
