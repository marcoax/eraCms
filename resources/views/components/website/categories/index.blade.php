<section class="home-container flex flex-col gap-3 pb-14 md:gap-4 md:pb-30">
    @if ($categories->isNotEmpty())
        <x-website.categories.item :category="$categories->first()" :position="1" featured />
        <div class="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-3">
            @foreach ($categories->skip(1)->values() as $category)
                <x-website.categories.item :category="$category" :position="$loop->iteration + 1" />
            @endforeach
        </div>
    @endif
</section>
