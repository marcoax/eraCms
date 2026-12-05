<form method="post" action="{{ url_locale(route('user.profile')) }}" class="auth-page-form grid md:grid-cols-2">
    @csrf
    <div>
        <x-website.ui.input
            for="firstname"
            autocomplete="given-name"
            placeholder="{{ __('website.firstname') }}"
            label="{{ __('website.firstname') }}"
            :value="old('firstname', $user->firstname)"
            required
        />
    </div>
    <div>
        <x-website.ui.input
            for="lastname"
            autocomplete="family-name"
            placeholder="{{ __('website.lastname') }}"
            label="{{ __('website.lastname') }}"
            :value="old('lastname', $user->lastname)"
            required
        />
    </div>
    <div class="md:col-span-2">
        <x-website.ui.input
            for="email"
            type="email"
            autocomplete="email"
            placeholder="{{ __('website.email') }}"
            label="{{ __('website.email') }}"
            :value="old('email', $user->email)"
            required
        />
    </div>
    <div class="md:col-span-2 md:flex md:justify-end">
        <x-website.users.action-button>{{ __('website.save') }}</x-website.users.action-button>
    </div>
</form>
