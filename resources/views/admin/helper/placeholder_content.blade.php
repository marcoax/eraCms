{{-- The Placeholder Content button of the full form: fills the empty required text fields, never saves. --}}
@if (! empty($placeholderContent))
    <placeholder-content-button :form="{{ json_encode($placeholderContent) }}"></placeholder-content-button>
@endif
