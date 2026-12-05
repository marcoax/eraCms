<x-admin.buttons.button
    type="copy"
    :record="$record ?? null"
    :class="$class ?? 'btn-outline'"
    title="admin.label.copy"
    :label="$label ?? null"
    href="#"
    data-url="{{ isset($section) ? ma_get_admin_section_url('/duplicate', $section, admin_list_query_string_parameters(), $article->id) : ma_get_admin_copy_url($article,admin_list_query_string_parameters()) }}"
/>
