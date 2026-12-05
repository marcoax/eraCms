<section class="reserved-profile-card" id="update-profile" aria-labelledby="update-profile-title">
    <header class="grid gap-1">
        <h2 id="update-profile-title">{{ __('users.profile.personal_details') }}</h2>
        <p>{{ __('users.profile.update_message') }}</p>
    </header>
    <div class="grid gap-4 md:gap-5">
        <x-website.users.avatar />
        <x-website.users.update-profile-form :user="$user" />
    </div>
</section>
