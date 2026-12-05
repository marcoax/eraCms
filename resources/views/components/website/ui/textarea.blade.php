<textarea
    {!! $attributes->merge(['class' =>"w-full p-2 border rounded-md focus:ring-2 focus:ring-blue-500"]) !!}
    id="{{ $for }}"
    name="{{ $for }}"
>{{ old($for) }}</textarea>
<x-website.ui.input-error-label for="{{ $for }}" />
