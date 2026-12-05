<fieldset class="checkout-fieldset">
    <legend>{{ trans('store.payment.method') }}</legend>
    @foreach ($payment_methods as $_method)
        <label class="checkout-option">
            <input
                type="radio"
                required
                name="payment_method_id"
                value="{{ $_method->id }}"
                {{ ($cart->payment_method_id==$_method->id)?'checked':'' }}
            />
            <span class="checkout-option__radio" aria-hidden="true"></span>
            <span class="checkout-option__body">
                <span class="checkout-option__title">{{ $_method->title }}</span>
            </span>
            <x-eracms_store-payment-fee-component :paymentMethod="$_method" />
        </label>
    @endforeach
    <x-website.ui.input-error-label class="pt-1" for="payment_method_id" srequired />
</fieldset>
