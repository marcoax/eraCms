<x-website.ui.form method="post" action="{{ url_locale('register') }}" class="grid grid-cols-2 {{ ($standalone ?? false) ? 'auth-page-form' : '' }}">
    @if (isset($redirectTo))
        <x-website.ui.input type="hidden" for="redirectTo" name="redirectTo" value="{{ $redirectTo }}" required />
    @endif

    <div class="col-span-2 w-full md:col-span-1">
        <x-website.ui.input for="firstname" :label="($standalone ?? false) ? __('website.firstname') : null" placeholder="{{ __('website.firstname') }}" autocomplete="given-name" bag="account" required />
    </div>
    <div class="col-span-2 w-full md:col-span-1">
        <x-website.ui.input for="lastname" :label="($standalone ?? false) ? __('website.lastname') : null" placeholder="{{ __('website.lastname') }}" autocomplete="family-name" bag="account" required />
    </div>
    <div class="col-span-2 w-full">
        <x-website.ui.input
            type="email"
            :label="($standalone ?? false) ? __('website.email') : null"
            autocomplete="email"
            placeholder="{{ trans('website.email') }}"
            for="email"
            :input-id="isset($inputIdPrefix) ? $inputIdPrefix.'email' : null"
            bag="account"
            required
        />
    </div>
    <div class="col-span-2 w-full">
        <x-website.ui.input
            type="password"
            for="password"
            :input-id="isset($inputIdPrefix) ? $inputIdPrefix.'password' : null"
            :label="($standalone ?? false) ? __('website.password') : null"
            autocomplete="new-password"
            passwordrules="{{ \App\eraCms\Tools\PasswordRules::browserRules() }}"
            placeholder="{{ trans('website.password') }}"
            bag="account"
            required
        />
    </div>
    <div class="peer col-span-2 w-full">
        <x-website.ui.input
            type="password"
            class="form-control"
            for="password_confirmation"
            :label="($standalone ?? false) ? __('message.password_confirm') : null"
            autocomplete="new-password"
            placeholder="{{ trans('message.password_confirm') }}"
            bag="account"
            required
        />
    </div>
    @if ($standalone ?? false)
        <p class="col-span-2 m-0 text-sm text-ink-750">{{ \App\eraCms\Tools\PasswordRules::message() }}</p>
        <div class="col-span-2 rounded-[14px] bg-page px-4 py-3.5 text-sm text-ink-750">
            <x-website.ui.checkbox for="privacy" required>{{ __('website.message.privacy') }}</x-website.ui.checkbox>
            <a class="ms-7 mt-1 inline-flex min-h-6 items-center text-inherit underline underline-offset-4" href="{{ page_permalink_by_id(3) }}">{{ __('website.privacy') }}</a>
        </div>
        <button type="submit" class="auth-page-submit col-span-2">{{ __('message.register') }}</button>
    @else
        <div class="col-span-2 w-full peer-hover:block md:hidden">
            <x-ui.alert class="animate-out my-3 mt-0 rounded-sm bg-gray-100 text-sm text-gray-800">
                {{ \App\eraCms\Tools\PasswordRules::message() }}
            </x-ui.alert>
        </div>
        <div class="col-span-2 w-full text-sm">
            <x-website.widgets.privacy-message />
        </div>
        <div class="col-span-2 mt-3 grid w-full gap-2 sm:flex sm:justify-end">
            <button type="submit" class="btn btn-success">{{ __('message.register') }}</button>
        </div>
    @endif
</x-website.ui.form>
