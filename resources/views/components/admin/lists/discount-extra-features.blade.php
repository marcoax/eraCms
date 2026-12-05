<div class="card">
    <h3 class="m-0 text-[15px] font-semibold text-foreground">{{ __('Welcome coupon for newsletters subscriber') }}</h3>
    <hr />
    <div class="flex flex-wrap items-end gap-x-8 gap-y-4 lg:items-center lg:[&_.form-label]:mb-0">
        <div class="flex flex-row-reverse items-center justify-end gap-3 lg:flex-row [&_.form-label]:mb-0">
            <x-admin.form.input-boolean
                :label="__('Enable/Disable')"
                :for="'Setting_value_'.$newsletter_coupon_discount_amount->id"
                :value="$newsletter_add_welcome_coupon->value"
                class="h-[38px]"
                data-list-boolean="{{ 'Setting_'.$newsletter_add_welcome_coupon->id }}"
                data-list-name="value"
                data-url="{{ route('admin.api.list_field', ['section' => 'settings', 'id' => $newsletter_add_welcome_coupon->id]) }}"
            />
        </div>
        <div class="flex w-full flex-col lg:w-auto lg:flex-row lg:items-center lg:gap-3">
            <x-admin.form.input
                :label="$newsletter_coupon_discount_amount->description"
                :for="'Setting_value_'.$newsletter_coupon_discount_amount->id"
                :value="$newsletter_coupon_discount_amount->value"
                class="lg:w-64"
                data-list-value="{{ 'Setting_'.$newsletter_coupon_discount_amount->id }}"
                data-list-name="value"
                data-url="{{ route('admin.api.list_field', ['section' => 'settings', 'id' => $newsletter_coupon_discount_amount->id]) }}"
            />
        </div>
    </div>
</div>
