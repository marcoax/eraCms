@use('App\eraCms\Tools\StringHelper')
@props(['description'])

{{-- Every chunk renders once, in source order: the first one gets no special layout. --}}
@foreach (StringHelper::contentParts($description) as $part)
    {!! $part !!}
@endforeach
