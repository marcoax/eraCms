<div class="edit-sidebar-relation card">
    <div class="header">
        <x-admin.card.side-bar id="page-block-list">
            <x-slot name="title">{!! trans('admin.label.page-relation-'.$relatedSection->title()) !!}</x-slot>
            @if ($canCreateRelated)
                <x-slot name="action">
                    <a
                        href="{{ ma_get_admin_create_url($relatedSection->modelName()) }}?model_relation={{ $relationConfig['foreign_relation'] }}&model_id={{ $relatedParentKey }}"
                        class="nav-link btn btn-outline btn-sm"
                    ><x-ui.icon name="plus" /></a>
                </x-slot>
            @endif
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            @foreach ($relationConfig['fields'] as $_field)
                                <th>{{ trans('admin.label.'.$_field) }}</th>
                            @endforeach
                            <th>{!! trans('admin.label.actions') !!}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($relatedItems as $_item)
                            <tr id="box_{{ class_basename($_item) }}_{{ $_item->id }}">
                                @foreach ($relationConfig['fields'] as $_field)
                                    <td>{{ $_item->$_field }}</td>
                                @endforeach
                                @include('admin.common.list-actions', ['actions' => $relatedActions, 'relatedSection' => $relatedSection, 'actionQueryKeys' => $actionQueryKeys, 'item' => $_item, 'can_edit' => true])
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card.side-bar>
    </div>
</div>
