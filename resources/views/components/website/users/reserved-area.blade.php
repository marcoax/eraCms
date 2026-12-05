@props([
    'title',
    'current' => null,
    'showOrders' => $defaultShowOrders,
    'showWishlist' => $defaultShowWishlist,
    'backUrl' => null,
    'backLabel' => null,
])

<main class="reserved-area bg-page">
    <div class="mx-auto grid max-w-[1320px] gap-5 px-3 pt-7 pb-14 md:gap-8 md:px-6 md:pt-14 md:pb-30">
        <header class="flex flex-col gap-[18px] px-2 md:flex-row md:flex-wrap md:items-end md:justify-between md:gap-6 md:px-0">
            <div class="grid min-w-0 gap-2.5 md:gap-3">
                @if ($backUrl)
                    <a href="{{ $backUrl }}" class="reserved-area-back">← {{ __('message.reserved_area') }} · {{ $backLabel }}</a>
                @else
                    <p class="m-0 font-mono text-[11px] tracking-[.12em] text-accent uppercase md:text-xs">{{ __('message.reserved_area') }}</p>
                @endif
                <h1 class="reserved-area-title">{{ $title }}</h1>
            </div>
            <nav aria-label="{{ __('message.reserved_area') }}" @class([
                'reserved-area-nav grid gap-1 rounded-pill bg-surface p-1 md:flex md:gap-1.5 md:p-1.5',
                'grid-cols-4' => $showOrders && $showWishlist,
                'grid-cols-3' => $showOrders !== $showWishlist,
                'grid-cols-2' => ! $showOrders && ! $showWishlist,
            ])>
                @if ($showOrders)
                    <a href="{{ url_locale(route('user.dashboard')) }}" @if ($current === 'orders') aria-current="page" @endif>{{ __('store.dashboard.orders') }}</a>
                @endif
                <a href="{{ url_locale(route('user.profile')) }}" @if ($current === 'profile') aria-current="page" @endif>{{ __('users.profile.title') }}</a>
                @if ($showWishlist)
                    <a href="{{ url_locale(route('user.wishlist')) }}" @if ($current === 'wishlist') aria-current="page" @endif>{{ __('store.wishlist.title') }}</a>
                @endif
                <x-website.ui.logout-button>{{ __('users.sign_out') }}</x-website.ui.logout-button>
            </nav>
        </header>
        {{ $slot }}
    </div>
</main>
