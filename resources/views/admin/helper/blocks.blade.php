<div class="flex items-baseline justify-between">
    <h2>{!! trans('admin.label.page-blocks') !!}</h2>

    <x-admin.buttons.create class="btn-default btn-lg hidden" :article="$blockSectionConfig->modelName()" />
</div>
<hr />
<div>
    <div class="table-container">
        <div class="table-responsive">
            <x-admin.lists.table.block-list :article="$article" :section-config="$blockSectionConfig">
            </x-admin.lists.table.block-list>
        </div>
    </div>
    <the-modal-view
        :config="{{ json_encode($blockConfig) }}"
        :modal-config="{{ json_encode($blockModalConfig) }}"
        :relation-model-id="{{ $article->id }}"
        size="full"
    >
    </the-modal-view>
</div>
