<admin-tooltip text="{{ trans('admin.message.delete_item') }}">
<a
    id="delete-{{ $key }}-{{ $id }}"
    class="{{ $class ?? '' }}"
    data-locale="{{ $locale??'' }}"
    href="#"
    aria-label="{{ trans('admin.message.delete_item') }}"
    data-delete-image
>
    <x-ui.icon name="trash" />
</a>
</admin-tooltip>
