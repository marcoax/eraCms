<x-website.ui.form method="post" action="{{ url_locale('/password/email') }}" class="auth-page-form grid">
    <x-website.partials.auth-feedback :errors="$errors->all()" :status="session('status')" />

    <p class="m-0 text-[15px] leading-relaxed text-ink-750">{{ __('message.password_forgot_description') }}</p>
    <div>
        <x-website.ui.input
            type="email"
            for="email"
            label="{{ __('website.email') }}"
            autocomplete="email"
            :enable-error="false"
            :aria-invalid="$errors->has('email') ? 'true' : null"
            required
        />
    </div>
    <button type="submit" class="auth-page-submit">{{ __('message.password_sent_reset_link') }}</button>
</x-website.ui.form>
