@if (count($items())>0))

<section class="page-section page-blocks">
    <div class="home-container flex flex-col gap-3 md:gap-4">
        @foreach ($items() as $block)
            <x-website.page-blocks.item :block="$block" type="blocks" />
        @endforeach
    </div>
</section>
@endif
