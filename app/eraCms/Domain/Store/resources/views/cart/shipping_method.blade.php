@if (StoreHelper::isShippingEnabled())
    <fieldset class="checkout-fieldset">
        <legend>{{ trans('store.shipping.method') }}</legend>
        <the-shipping-method
            :shipping-methods="{{ json_encode($shipping_methods()) }}"
            shipping-notes="{{ $cart->shipping_notes }}"
            item-id="{{ $cart->shipping_method_id }}"
        >
        </the-shipping-method>
        <x-website.ui.form-error-label class="pt-1" field="shipping_method_id" srequired />
    </fieldset>
@else
    <p class="checkout-note">{{ __('store.shipping.free') }}</p>
@endif
