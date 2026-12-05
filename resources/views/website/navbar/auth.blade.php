@if (EraFeatures::hasReservedArea())
    @if (! Auth::guard()->check())
        <li class="nav-item">
            <a class="nav-link" href="{{ url_locale('users/login') }}"> {{ trans('auth.login') }} </a>
        </li>
    @else
        <li class="nav-item dropdown">
            <a
                class="nav-link dropdown-toggle"
                href="#"
                role="button"
                id="dd_auth"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            ><x-ui.icon name="user" /></a>
            <div class="dropdown-menu" aria-labelledby="#dd_auth">
                @if (StoreFeatures::isStoreEnabled())
                    <a class="dropdown-item" href="{{ url_locale('users/dashboard') }}">
                        <x-ui.icon name="house-user" /> {{ trans('auth.dashboard') }}
                    </a>
                @endif
                @if (StoreFeatures::hasWishlist())
                    <a class="dropdown-item" href="{{ route('user.wishlist') }}">
                        <x-ui.icon name="star" /> {{ trans('store.wishlist.title') }}
                    </a>
                @endif
                <a class="dropdown-item" href="{{ url_locale('users/profile') }}">
                    <x-ui.icon name="user" /> {{ trans('auth.profile') }}
                </a>
                <x-website.ui.logout-button class="dropdown-item">
                    <x-ui.icon name="sign-out-alt" /> {{ trans('auth.logout') }}
                </x-website.ui.logout-button>
            </div>
        </li>
    @endif
@endif
