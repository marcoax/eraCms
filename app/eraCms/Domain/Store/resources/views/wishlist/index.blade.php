@extends('website.app')
@section('content')
    <x-website.users.reserved-area
        :title="$article?->title ?? __('store.wishlist.title')"
        current="wishlist"
    >
        <wishlist
            :items="{{ Js::from($wishlist_items) }}"
            shop-url="{{ url_locale(route('shop.index')) }}"
            shop-label="{{ __('store.order.back_to_shop') }}"
        ></wishlist>
    </x-website.users.reserved-area>
@endsection
