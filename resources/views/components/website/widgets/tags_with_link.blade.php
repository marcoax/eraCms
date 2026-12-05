@unless ($tags->isEmpty())
    <ul {!! $attributes->merge(['class' =>"tags list-inline"]) !!}>
        @foreach ($tags as $tag)
            <li class="list-inline-item tags-item">
                <a href="tags/{{ $tag->slug }}" target="_new" class="badge tags-badge bg-color-4">{{ $tag->title }} </a>
            </li>
        @endforeach
    </ul>
@endunless
