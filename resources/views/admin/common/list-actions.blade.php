@if ($actions->permitted() !== [])
    <td class="list-actions">
        <div class="inline-flex items-center gap-2">
            @if ($actions->allows('edit'))
                <a
                    href="{{ ma_get_admin_edit_url($item, $actionQueryKeys) }}"
                    class="btn btn-outline"
                    data-role="edit-item"
                >
                    <x-ui.icon name="edit" set="fa" />
                    @if (config('eraCms.admin.option.list.show-labels'))
                        {!! trans('admin.label.edit') !!}
                    @endif
                </a>
            @endif

            @if ($actions->allows('delete'))
                <a
                    id="delete_{{ class_basename($item) }}_{{ $item->id }}"
                    data-role="delete-item"
                    data-message="{{ method_exists($item, 'adminListDeleteMessage') ? $item->adminListDeleteMessage() : $relatedSection->deleteMessage() }}"
                    href="#"
                    data-url="{{ route('admin.api.delete', ['section' => $relatedSection->section, 'id' => $item->id]) }}"
                    class="btn btn-outline-danger"
                >
                    <x-ui.icon name="trash" set="fa" />
                    @if (config('eraCms.admin.option.list.show-labels'))
                        {!! trans('admin.label.delete') !!}
                    @endif
                </a>
            @endif
        </div>
    </td>
@endif
