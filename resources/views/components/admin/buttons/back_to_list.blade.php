<x-admin.buttons.button
    type="back_to_list"
    icon="reply"
    :class="$class ?? 'btn-outline'"
    :title="$title ?? 'admin.message.back_to_list'"
    href="{{ isset($section) ? ma_get_admin_section_url('/list', $section, admin_list_query_string_parameters()) : ma_get_admin_list_url($article,admin_list_query_string_parameters()) }}"
/>
