@if ($canCopy || $canCreate || $canViewList || $canPreview)
<x-admin.card.side-bar id="edit-sidebar">
    <x-slot name="title">{!! trans('admin.label.actions') !!}</x-slot>
    <ul>
        @if ($canCopy)
            <li>
                <x-admin.card.side-bar-link href="#" data-role="copy-item" data-url="{{ ma_get_admin_section_url('/duplicate', $sectionConfig->section, admin_list_query_string_parameters(), $article->id) }}" icon="copy">{!! trans('admin.label.copy') !!}</x-admin.card.side-bar-link>
            </li>
        @endif
        @if ($canCreate)
            <li>
                <x-admin.card.side-bar-link href="{{ ma_get_admin_section_url('/create', $sectionConfig->section, admin_list_query_string_parameters()) }}" icon="plus">{!! trans('admin.message.add_new_item') !!}</x-admin.card.side-bar-link>
            </li>
        @endif
        @if ($canViewList)
            <li>
                <x-admin.card.side-bar-link href="{{ ma_get_admin_section_url('/list', $sectionConfig->section, admin_list_query_string_parameters()) }}" icon="reply">{!! trans('admin.message.back_to_list') !!}</x-admin.card.side-bar-link>
            </li>
        @endif
        @if ($canPreview)
            <li>
                <x-admin.card.side-bar-link href="{{ ma_get_admin_preview_url($article) }}" icon="eye" target="_new">{!! trans('admin.message.view_page') !!}</x-admin.card.side-bar-link>
            </li>
        @endif
    </ul>
</x-admin.card.side-bar>
@endif
@if ($sectionConfig->showBlock())
    <x-admin.partial.page-block-list :item="$article" :model="$sectionConfig->modelName()" />
@endif
@include('admin.common.edit-sidebar-relations')
