<shopping-cart
    cart-url="{{ url_locale('cart') }}"
    icon="fas fa-{{ config('eraCms.store.cart.icon') }} hover:text-gray-500"
    :cart="{{ json_encode(StoreHelper::getSessionCart()) }}"
>
</shopping-cart>
