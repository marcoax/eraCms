<div class="grid grid-cols-12 gap-x-6">
    <div class="col-span-12 md:col-span-5 lg:col-span-5">
        <input name="street" type="text" value="{{ $model->phone }}" class="form-control" />
    </div>
    <div class="col-span-12 md:col-span-2 lg:col-span-2 md:flex md:flex-col md:items-end md:justify-center md:text-right">
        <label class="form-label md:mb-0"> {{ trans('admin.label.mobile') }} <mark>*</mark> </label>
    </div>
    <div class="col-span-12 md:col-span-5 lg:col-span-5">
        <input name="street" type="text" value="{{ $model->mobile }}" class="form-control" />
    </div>
</div>
