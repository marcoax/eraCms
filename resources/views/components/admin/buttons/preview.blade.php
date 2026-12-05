<x-admin.buttons.button
    type="preview"
    icon="eye"
    :record="$record ?? null"
    :class="$class ?? 'btn-outline'"
    target="_new"
    title="admin.message.view_page"
    :label="$label ?? null"
    href="{{ ma_get_admin_preview_url($article) }}"
/>
