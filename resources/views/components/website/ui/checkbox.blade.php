<div class="form-check">
    <input
        type="checkbox"
        {!! $attributes->merge(['class' => 'form-check-input' . ($hasError($for) ? ' is-invalid' : '')]) !!}
        {{ $attributes }}
        name="{{ $for }}"
        id="{{ $for }}"
        @checked(old($for, $value))
    />
    <label class="form-check-label" for="{{ $for }}"> {{ $slot }} </label>
    <x-website.ui.input-error-label class="pt-1" for="{{ $for }}"> </x-website.ui.input-error-label>
</div>
