<div class="col-span-12 sm:col-span-3 lg:col-span-2 sm:flex sm:flex-col sm:items-end sm:justify-center sm:text-right">
    <label for="password" class="form-label sm:mb-0">{{ __('message.password') }} <br /> </label>
</div>
<div class="col-span-12 sm:col-span-9 lg:col-span-10">
    <base-password
        id="password"
        name="password"
        autocomplete="new-password"
        placeholder="{{ __('message.password') }}"
        :clearable="false"
        error="{{ isset($errors) ? $errors->first('password') : '' }}"
    ></base-password>
    {{ \App\eraCms\Tools\PasswordRules::message() }}
</div>

<div class="col-span-12 sm:col-span-3 lg:col-span-2 mt-2 sm:flex sm:flex-col sm:items-end sm:justify-center sm:text-right">
    <label for="password_confirmation" class="form-label sm:mb-0">{{ __('message.password_confirm') }}</label>
</div>
<div class="col-span-12 sm:col-span-9 lg:col-span-10 mt-2">
    <base-password
        id="password_confirmation"
        name="password_confirmation"
        autocomplete="new-password"
        placeholder="{{ __('message.password_confirm') }}"
        :clearable="false"
        error="{{ isset($errors) ? $errors->first('password_confirmation') : '' }}"
    ></base-password>
</div>
