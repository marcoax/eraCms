<x-website.ui.form class="login-form flex flex-col {{ ($standalone ?? false) ? 'auth-page-form' : '' }}" method="post" action="{{ url_locale('users/login') }}">
    @if (isset($redirectTo))
        <input type="hidden" name="redirectTo" value="{{ $redirectTo }}" />
    @endif
    <div class="w-full">
        <x-website.ui.input
            type="email"
            for="email"
            :input-id="isset($inputIdPrefix) ? $inputIdPrefix.'email' : null"
            :label="($standalone ?? false) ? __('website.email') : null"
            autocomplete="username"
            placeholder="{{ __('website.email') }}"
            required
        />
    </div>
    <div class="relative w-full">
        @if ($standalone ?? false)
            <a class="absolute end-0 top-0 hidden text-sm text-ink-750 underline underline-offset-4 md:inline" href="{{ url_locale('/password/reset') }}">
                {{ __('message.password_forgot_your') }}
            </a>
        @endif
        <x-website.ui.input
            type="password"
            :label="($standalone ?? false) ? __('website.password') : null"
            for="password"
            :input-id="isset($inputIdPrefix) ? $inputIdPrefix.'password' : null"
            value=""
            autocomplete="current-password"
            placeholder="{{ __('website.password') }}"
            required
        />
    </div>
    <div class="login-form-support flex flex-col gap-3 py-0 text-sm md:py-4 lg:flex lg:flex-row lg:justify-between">
        <x-website.ui.checkbox for="remember"> {{ __('message.remember_me') }} </x-website.ui.checkbox>
        <a class="{{ ($standalone ?? false) ? 'text-ink-750 underline underline-offset-4 md:hidden' : 'text-4' }}" href="{{ url_locale('/password/reset') }}"> {{ __('message.password_forgot_your') }} </a>
    </div>

    <div class="w-full">
        <button type="submit" class="{{ ($standalone ?? false) ? 'auth-page-submit' : 'btn btn-success w-full' }}">{{ __('message.sign_in') }}</button>
    </div>
    @if (EraFeatures::hasFeature('enable_social_auth'))
        <x-eracms_social-login-component :label="trans('auth.social_login')" :redirectTo="$redirectTo ?? ''" />
    @endif

    @if (! ($standalone ?? false) && ! isset($with_register))
        <div class="login-form-not-registered mt-5 flex justify-between gap-4 text-sm md:mt-6 md:justify-center md:text-base">
            {{ __('message.not_registered') }}
            <a class="text-accent ms-1" href="{{ url_locale('/register') }}">{{ __('message.new_user') }}</a>
        </div>
    @endif
</x-website.ui.form>
