@if ($show())
    <section {{ $attributes->merge(['class' => 'shipping_disclaimer py-2 uppercase text-sm bg-primary text-white']) }}>
        <div class="container">
            <div class="w-full text-center">{!! $getLabel() !!}</div>
        </div>
    </section>
@endif
