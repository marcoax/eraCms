<x-admin.form.label :label="$label" />
<button
    type="button"
    role="switch"
    {{ $attributes->merge(['class' => 'list-switch', 'aria-label' => $label, 'aria-checked' => $attributes->get('value') ? 'true' : 'false']) }}
></button>
