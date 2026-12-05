@if ($show())
    <section {{ $attributes->merge(['class' => 'shipping_disclaimer py-2  bg-primary text-white text-sm uppercase text-center']) }}>
        <div class="container">
            <div class="m-auto w-full text-sm">{!! $banner->description !!}</div>
        </div>
    </section>
@endif
