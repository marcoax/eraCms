<x-admin.card.side-bar id="edit-sidebar">
    <x-slot name="title">{!! trans('admin.label.actions') !!}</x-slot>
    <ul>
        @if (auth_user('admin')->action('copy', $sectionConfig) && $article->id != '')
            <li>
                <x-admin.card.side-bar-link href="#" data-role="copy-item" data-url="{{ ma_get_admin_section_url('/duplicate', $sectionConfig->section, admin_list_query_string_parameters(), $article->id) }}" icon="copy">{!! trans('admin.label.copy') !!}</x-admin.card.side-bar-link>
            </li>
            <li>
                <x-admin.card.side-bar-link href="{{ ma_get_admin_edit_url($article->model) }}#block_tab" icon="reply">{!! trans('admin.label.back_to') !!} {{ strip_tags($article->model->title) }}</x-admin.card.side-bar-link>
            </li>
        @endif
    </ul>
</x-admin.card.side-bar>
