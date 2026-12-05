<div class="grid grid-cols-12 gap-2" {{ $group }}>
    <input type="hidden" value="{{ $selected }}" name="{{ $key }}" id="{{ $key }}">
    @foreach ($images as $image)
        <div class="col-span-4 md:col-span-2"><a href="#" data-image-relation="{{ $key }}" data-image-id="{{ $image['id'] }}" class="thumbnail {{ $image['active'] ? 'active' : 'inactive' }}">
            <img src="{{ $image['url'] }}" alt="{{ $image['title'] }}" class="max-w-full h-auto">
        </a></div>
    @endforeach
</div>
