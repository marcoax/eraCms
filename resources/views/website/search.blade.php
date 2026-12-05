@extends('website.app')
@section('content')
    <main>
        <x-website.partials.page-heading :article="$article" :title="$article?->headingTitle() ?? __('website.search')" />
        <section class="home-container py-5 md:py-10">
            <catalogue
                :categories="{{ Js::from($categories) }}"
                :cart-items="{{ Js::from($cartItems) }}"
                :store-enabled="{{ Js::from($storeEnabled) }}"
                :show-prices="{{ Js::from($showPrices) }}"
            ></catalogue>
        </section>
    </main>
@endsection
