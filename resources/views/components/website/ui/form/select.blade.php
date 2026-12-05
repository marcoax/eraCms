{{ old($for) }}
<select
    id="{{ $for }}"
    name="{{ $for }}"
    {!! $attributes->merge(['class' =>"form-control".($hasError($for) ? ' is-invalid' : '')]) !!}
>
    @foreach ($options as $_option)
        <option
            @selected((old($for) == $selectedKey && $selectedKey != '') || $selectedKey == $_option->idListable)
            value="{{ $_option->idListable }}"
        >
            {{ $_option->labelListable }}
        </option>
    @endforeach
</select>
