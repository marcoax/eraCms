<x-admin.card.side-bar id="edit-sidebar">
    <x-slot name="title">{!! trans('admin.label.actions') !!}</x-slot>
    <ul>
        @if ($article->id != '')
            <li>
                <x-admin.card.side-bar-link href="{{ ma_get_admin_edit_url($article->product) }}#combinations_tab" icon="reply">{!! trans('admin.label.back_to') !!} {{ $article->product->title }}</x-admin.card.side-bar-link>
            </li>
        @endif
    </ul>
</x-admin.card.side-bar>
