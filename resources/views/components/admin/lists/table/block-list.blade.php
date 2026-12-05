<table class="admin-table">
    <thead>
        <tr>
            <th>{{ trans('admin.label.id') }}</th>
            <th>{{ trans('admin.label.image') }}</th>
            <th>{{ trans('admin.label.title') }}</th>
            <th>{{ trans('admin.label.subtitle') }}</th>
            <th>{{ trans('admin.label.sort') }}</th>
            <th>{{ trans('admin.label.status') }}</th>
            <th>{{ trans('admin.label.actions') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($blockItems as $block)
            <tr id="box_{{ class_basename($block) }}_{{ $block->id }}">
                <td>{!! $block->id !!}</td>
                <td class="m-auto">
                    @if ($block->image)
                        <img
                            src="{!! era_image_url($block->image, config('eraCms.image.admin_small'),$block->getMediaFolder()) !!}"
                            class="img-thumb m-auto"
                        />
                    @endif
                </td>
                <td>{!! $block->title !!}</td>
                <td>{!! $block->subtitle !!}</td>
                <td>
                    <input
                        id="{!! class_basename($block).'_sort_'.$block->id !!}"
                        class="form-control form-control-sm"
                        name="{!! class_basename($block).'_sort_'.$block->id !!}"
                        type="number"
                        value="{{ $block->sort }}"
                        data-list-value="{!! class_basename($block).'_'.$block->id !!}"
                        data-list-name="sort"
                        data-url="{{ route('admin.api.list_field', ['section' => $sectionConfig->section, 'id' => $block->id]) }}"
                        autocomplete="off"
                    />
                </td>
                <td>
                    <button
                        type="button"
                        role="switch"
                        class="list-switch"
                        aria-label="{{ trans('admin.label.is_active') }}"
                        aria-checked="{{ $block->is_active ? 'true' : 'false' }}"
                        data-list-boolean="{!! class_basename($block).'_'.$block->id !!}"
                        data-list-name="is_active"
                        data-url="{{ route('admin.api.list_field', ['section' => $sectionConfig->section, 'id' => $block->id]) }}"
                    ></button>
                </td>
                <td class="list-actions">
                    <div class="inline-flex items-center gap-2">
                        <x-admin.buttons.button
                            type="edit"
                            :class="$class ?? 'btn-outline'"
                            href="{{ ma_get_admin_edit_url($block, $actionQueryKeys) }}"
                        />

                        <a
                            href="#"
                            class="btn btn-outline-danger btn-sm"
                            data-delete-block
                            data-url="{{ route('admin.api.delete', ['section' => $sectionConfig->section, 'id' => $block->id]) }}"
                            id="delete_{{ class_basename($block) }}_{{ $block->id }}"
                        >
                            <x-ui.icon name="trash" />
                            @if (config('eraCms.admin.option.list.show-labels'))
                                {!! trans('admin.label.delete') !!}
                            @endif
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
