<form method="post" action="{{ url_locale(route('user.change-password')) }}" class="auth-page-form grid">
    @csrf
    <div>
        <x-website.ui.input
            type="password"
            autocomplete="current-password"
            for="current_password"
            label="{{ __('website.current_password') }}"
            placeholder="{{ __('website.current_password') }}"
        />
    </div>
    <div>
        <x-website.ui.input
            type="password"
            autocomplete="new-password"
            for="password"
            label="{{ __('message.new_password') }}"
            aria-describedby="update-password-policy"
            passwordrules="{{ \App\eraCms\Tools\PasswordRules::browserRules() }}"
            placeholder="{{ __('message.new_password') }}"
        />
    </div>
    <div>
        <x-website.ui.input
            type="password"
            autocomplete="new-password"
            for="password_confirmation"
            label="{{ __('message.password_confirm') }}"
            placeholder="{{ __('message.password_confirm') }}"
        />
    </div>
    <div class="md:flex md:justify-end">
        <x-website.users.action-button>{{ __('website.save') }}</x-website.users.action-button>
    </div>
</form>
