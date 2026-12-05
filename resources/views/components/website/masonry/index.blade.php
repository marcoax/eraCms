<section class="widgets-masonry">
    <x-website.masonry.search-bar :categories="$categories" />
    <div class="widgets-masonry__grid">
        <div id="widgets-masonry-item" class="grid">
            <div class="grid-sizer"></div>
            @foreach ($items as $item)
                <x-website.masonry.item :item="$item">
                    <x-slot name="caption" class="text-accent">{{ $item->category?->title }}</x-slot>
                </x-website.masonry.item>
            @endforeach
        </div>
    </div>
</section>
@once
    @push('scripts')
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => {
                @if($categories)
      // init Isotope  if category are present
     initIsotope(".grid-item", ".widgets-masonry-bar");
      @else
    // init masonry
      initMasonry(".grid-item");
      @endif
            });
        </script>
    @endpush
@endonce
