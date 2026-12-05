<tabs-trigger value="{{ $tab['context'] }}_tab">
    <x-ui.icon :name="$tab['icon']" /> {{ trans('admin.label.'.$tab['title']) }}
</tabs-trigger>
