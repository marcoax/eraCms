<x-website.ui.form method="post" action="{{ url_locale('/password/reset') }}" class="auth-page-form grid">
    <input type="hidden" name="token" value="{{ $token }}" />
    <x-website.partials.auth-feedback :errors="$errors->all()" />

    <div>
        <x-website.ui.input
            type="email"
            for="email"
            autocomplete="email"
            :value="old('email', $email)"
            label="{{ __('website.email') }}"
            :enable-error="false"
            :aria-invalid="$errors->has('email') ? 'true' : null"
            required
        />
    </div>
    <div>
        <x-website.ui.input
            type="password"
            for="password"
            autocomplete="new-password"
            passwordrules="{{ \App\eraCms\Tools\PasswordRules::browserRules() }}"
            label="{{ __('message.new_password') }}"
            placeholder="{{ __('message.new_password') }}"
            required
        />
        <p class="mt-2 mb-0 text-sm text-ink-750">{{ \App\eraCms\Tools\PasswordRules::message() }}</p>
    </div>
    <div>
        <x-website.ui.input
            type="password"
            for="password_confirmation"
            autocomplete="new-password"
            label="{{ __('message.password_confirm') }}"
            placeholder="{{ __('message.password_confirm') }}"
            required
        />
    </div>
    <button type="submit" class="auth-page-submit">{{ __('message.password_reset') }}</button>
</x-website.ui.form>
