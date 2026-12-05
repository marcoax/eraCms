@if ($sectionConfig->hasRelations())
    <div id="edit-sidebar-relations" class="flex flex-col gap-4">
        @foreach ($sectionConfig->relations() as $_relation => $_relationConfig)
            @include('admin.common.edit-sidebar-relation-item', ['relation' => $_relation, 'relationConfig' => $_relationConfig])
        @endforeach
    </div>
@endif
