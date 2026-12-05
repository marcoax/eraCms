<div id="billing_address_box" @style(['display:none' => ! $billingAddressIsDifferent])>
    <h2 class="checkout-form__title">{{ trans('store.order.billing') }}</h2>
    <div class="checkout-grid">
        <div class="col-span-6 md:col-span-3">
            <x-website.ui.input
                for="billing_firstname"
                :label="__('website.firstname')"
                placeholder="{{ __('website.firstname') }}"
                value="{{ $cart->billing_firstname }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-3">
            <x-website.ui.input
                for="billing_lastname"
                :label="__('website.lastname')"
                placeholder="{{ __('website.lastname') }}"
                value="{{ $cart->billing_lastname }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-4">
            <x-website.ui.input
                for="billing_street"
                :label="__('store.address.fields.street')"
                placeholder="{{ __('store.address.fields.street') }}"
                value="{{ $cart->billing_address?->street }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-2">
            <x-website.ui.input
                for="billing_number"
                :label="__('store.address.fields.number')"
                placeholder="{{ __('store.address.fields.number') }}"
                value="{{ $cart->billing_address?->number }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-2">
            <x-website.ui.input
                for="billing_zip_code"
                :label="__('store.address.fields.zip_code')"
                placeholder="{{ __('store.address.fields.zip_code') }}"
                value="{{ $cart->billing_address?->zip_code }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-2">
            <x-website.ui.input
                for="billing_city"
                :label="__('store.address.fields.city')"
                placeholder="{{ __('store.address.fields.city') }}"
                value="{{ $cart->billing_address?->city }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-2">
            <x-website.ui.input
                for="billing_province"
                :label="__('store.address.fields.province')"
                placeholder="{{ __('store.address.fields.province') }}"
                value="{{ $cart->billing_address?->province }}"
                srequired
            />
        </div>
        <div class="col-span-6">
            <label for="billing_country_id">{{ __('store.address.fields.country') }}</label>
            <x-website.ui.form.select
                for="billing_country_id"
                selectedKey="{{ $cart->billing_address?->country_id }}"
                :default="50"
                model="country"
            >
            </x-website.ui.form.select>
        </div>
        <div class="col-span-6 md:col-span-3">
            <x-website.ui.input
                for="billing_phone"
                :label="__('store.address.fields.phone')"
                placeholder="{{ __('store.address.fields.phone') }}"
                value="{{ $cart->billing_address?->phone }}"
                srequired
            />
        </div>
        <div class="col-span-6 md:col-span-3">
            <x-website.ui.input
                for="billing_email"
                :label="__('store.address.fields.email')"
                placeholder="{{ __('store.address.fields.email') }}"
                value="{{ $cart->billing_address?->email }}"
                srequired
            />
        </div>
        <div class="col-span-6">
            <x-website.ui.input
                for="billing_vat"
                :label="__('store.address.fields.vat')"
                placeholder="{{ __('store.address.fields.vat') }}"
                value="{{ $cart->billing_address?->vat }}"
            />
        </div>
    </div>
</div>
