@if ($show())
    <section {{ $attributes->merge(['class' => ' py-0 uppercase text-sm bg-primary text-white']) }}>
        <div class="  ">
            <div class="flex gap-3 overflow-x-auto md:justify-center md:gap-10">
                <div class="flex-none py-3">
                    <a class="user-nav" href="{{ url_locale('users/dashboard') }}">
                        <x-ui.icon name="house-user" /> {{ trans('auth.dashboard') }}
                    </a>
                </div>
                <div class="flex-none py-3">
                    <a class="user-nav" href="{{ url_locale('users/profile') }}">
                        <x-ui.icon name="user" /> {{ trans('auth.profile') }}
                    </a>
                </div>
                <div class="flex-none py-3">
                    <a class="user-nav" href="{{ route('user.wishlist') }}">
                        <x-ui.icon name="star" /> {{ trans('store.wishlist.title') }}
                    </a>
                </div>
                <div class="w-50 flex-none py-3">
                    <x-website.ui.logout-button class="user-nav cursor-pointer">
                        <x-ui.icon name="sign-out-alt" /> SIGN OUT
                    </x-website.ui.logout-button>
                </div>
            </div>
        </div>
    </section>
@endif
