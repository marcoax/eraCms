<h2 class="checkout-form__title">{{ trans('store.order.shipping') }}</h2>
<div class="checkout-grid">
    <div class="col-span-6 md:col-span-3">
        <x-website.ui.input
            for="firstname"
            :label="__('website.firstname')"
            placeholder="{{ __('website.firstname') }}"
            value="{{ $cart->shipment_firstname }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-website.ui.input
            for="lastname"
            :label="__('website.lastname')"
            placeholder="{{ __('website.lastname') }}"
            value="{{ $cart->shipment_lastname }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-4">
        <x-website.ui.input
            for="street"
            :label="__('store.address.fields.street')"
            placeholder="{{ __('store.address.fields.street') }}"
            value="{{ $cart->shipping_address?->street }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-2">
        <x-website.ui.input
            for="number"
            :label="__('store.address.fields.number')"
            placeholder="{{ __('store.address.fields.number') }}"
            value="{{ $cart->shipping_address?->number }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-2">
        <x-website.ui.input
            for="zip_code"
            :label="__('store.address.fields.zip_code')"
            placeholder="{{ __('store.address.fields.zip_code') }}"
            value="{{ $cart->shipping_address?->zip_code }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-2">
        <x-website.ui.input
            for="city"
            :label="__('store.address.fields.city')"
            placeholder="{{ __('store.address.fields.city') }}"
            value="{{ $cart->shipping_address?->city }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-2">
        <x-website.ui.input
            for="province"
            :label="__('store.address.fields.province')"
            placeholder="{{ __('store.address.fields.province') }}"
            value="{{ $cart->shipping_address?->province }}"
            required
        />
    </div>
    <div class="col-span-6">
        <label for="country_id">{{ __('store.address.fields.country') }}</label>
        <x-website.ui.form.select
            for="country_id"
            selectedKey="{{ $cart->shipping_address?->country_id }}"
            :default="50"
            model="country"
            required
        >
        </x-website.ui.form.select>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-website.ui.input
            for="phone"
            :label="__('store.address.fields.phone')"
            placeholder="{{ __('store.address.fields.phone') }}"
            value="{{ $cart->shipping_address?->phone }}"
            required
        />
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-website.ui.input
            for="email"
            type="email"
            :label="__('store.address.fields.email')"
            placeholder="{{ __('store.address.fields.email') }}"
            value="{{ $cart->shipment_email }}"
            required
        />
    </div>
    <div class="col-span-6">
        <x-website.ui.input
            for="vat"
            :label="__('store.address.fields.vat')"
            placeholder="{{ __('store.address.fields.vat') }}"
            value="{{ $cart->shipping_address?->vat }}"
        />
    </div>
</div>
<label class="checkout-check" for="shippingAsBilling">
    <input
        type="checkbox"
        name="shippingAsBilling"
        value="1"
        id="shippingAsBilling"
        @checked($billingAddressIsDifferent)
        onclick="document.getElementById('billing_address_box').style.display = this.checked ? '' : 'none'"
    />
    {{ trans('store.order.billing_different_address') }}
</label>
<x-website.ui.input-error-label class="pt-1" for="billing_shippingAsBilling"> </x-website.ui.input-error-label>
