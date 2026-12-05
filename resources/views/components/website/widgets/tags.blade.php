@php $tags = collect([]); @endphp
@unless ($tags->isEmpty())
    <div {!! $attributes->merge(['class' =>" flex gap-1 tags "]) !!}>
        @foreach ($tags as $tag)
            <div class="badge tags-badge bg-4 hover:bg-5 hover:text-primary rounded px-2 py-1 text-sm">
                {{ $tag->title }}
            </div>
        @endforeach
    </div>
@endunless
