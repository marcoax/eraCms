@if ($categories)
    <nav class="widgets-masonry-bar" aria-label="{{ __('website.all') }}">
        <a href="#" data-filter="*" class="active all">{{ __('website.all') }}</a>
        @foreach ($categories as $category)
            <a href="#" data-filter=".{{ strtolower($category->slug) }}">{{ $category->title }}</a>
        @endforeach
    </nav>
@endif
