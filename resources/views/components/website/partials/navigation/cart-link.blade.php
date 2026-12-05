{{-- Text link to the cart for the menu panels; the header keeps the <shopping-cart> icon with its counter. --}}
@if (StoreFeatures::isStoreEnabled())
    <a {{ $attributes->class('nav-pill') }} href="{{ url_locale('cart') }}">{{ trans('store.cart.title') }}</a>
@endif
