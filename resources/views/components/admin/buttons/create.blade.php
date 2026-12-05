<x-admin.buttons.button
    type="create"
    icon="plus"
    :class="$class ?? 'btn-primary'"
    :title="$title ?? 'admin.message.create'"
    :label="$label ?? null"
    href="{{ isset($section) ? ma_get_admin_section_url('/create', $section, admin_list_query_string_parameters()) : ma_get_admin_create_url($article,admin_list_query_string_parameters()) }}"
/>
