{{-- The Text Revision command of a text field: shown while the field has text, never saves. --}}
<text-revision-button
    section="{{ $textRevision['section'] }}"
    field="{{ $field }}"
    :max-length="{{ $textRevision['fields'][$field]['maxLength'] }}"
    :html="{{ json_encode($textRevision['fields'][$field]['html']) }}"
    :modes="{{ json_encode($textRevision['modes']) }}"
></text-revision-button>
