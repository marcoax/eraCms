<section class="reserved-profile-card" id="update-password" aria-labelledby="update-password-title">
    <header class="grid gap-1">
        <h2 id="update-password-title">{{ __('users.profile.update_password') }}</h2>
        <p id="update-password-policy">{{ \App\eraCms\Tools\PasswordRules::message() }}</p>
    </header>
    <x-website.users.update-password-form />
</section>
