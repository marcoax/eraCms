{{-- Below 1024px a bar fixed to the bottom of the screen, so saving needs no scrolling. --}}
<div id="edit-form-buttons" class="fixed inset-x-0 bottom-0 z-20 border-t bg-card px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:static lg:z-auto lg:mt-4 lg:flex lg:justify-end lg:border-0 lg:bg-transparent lg:p-0">
    <button type="submit" class="btn btn-primary h-[48px] w-full gap-2 font-medium tracking-normal normal-case lg:h-[38px] lg:w-auto lg:px-[18px]"><x-ui.icon name="save" /> {{ trans('admin.label.save') }}</button>
</div>
