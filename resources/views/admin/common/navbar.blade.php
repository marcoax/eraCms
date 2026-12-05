@php
    $adminUser = Auth::guard('admin')->user();
    $menuIconClass = 'w-[16px] text-center text-muted-foreground';
@endphp
@inject('adminTool', 'App\eraCms\Admin\AdminToolComponent')
@php($adminTools = $adminTool->getData())
<header
    class="sticky top-0 z-10 flex h-[56px] shrink-0 items-center gap-[10px] border-b bg-card px-[8px] lg:h-[64px] lg:pr-[28px] lg:pl-[16px]"
>
    <side-bar-toggle></side-bar-toggle>

    <a href="{{ route('admin_dashboard') }}" class="absolute left-1/2 -translate-x-1/2 lg:hidden">
        <x-admin.ui.logo class="h-[24px]" />
    </a>

    <div class="ml-auto flex items-center gap-[4px]">
        @if ($adminTools->isNotEmpty())
            <dropdown-menu>
                <dropdown-menu-trigger
                    class="hidden h-[38px] cursor-pointer items-center gap-[6px] rounded-md px-[12px] hover:bg-muted lg:flex"
                >
                    <x-ui.icon name="screwdriver-wrench" :class="$menuIconClass" />{{ trans('admin.label.tools') }}<x-ui.icon name="chevron-down" class="text-[10px] text-muted-foreground" />
                </dropdown-menu-trigger>
                <dropdown-menu-content align="end">
                    @include('admin.common.navbar-tools')
                </dropdown-menu-content>
            </dropdown-menu>
        @endif

        <button
            type="button"
            data-theme-toggle
            class="hidden size-[38px] shrink-0 cursor-pointer items-center justify-center rounded-md text-muted-foreground hover:bg-muted lg:flex"
            aria-label="{{ trans('admin.label.toggle_theme') }}"
        >
            <span class="dark:hidden"><x-ui.icon name="moon" /></span><span class="hidden dark:inline"><x-ui.icon name="sun" /></span>
        </button>

        <dropdown-menu>
            <dropdown-menu-trigger
                class="flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center gap-[10px] rounded-md hover:bg-muted lg:min-h-[38px] lg:px-[8px]"
                aria-label="{{ $adminUser->full_name }}"
            >
                <span
                    class="flex size-[32px] shrink-0 items-center justify-center rounded-full bg-accent text-[12px] font-semibold text-primary"
                    aria-hidden="true"
                    >{{ $adminUser->initials }}</span
                >
                <span class="hidden font-medium lg:inline">{{ $adminUser->full_name }}</span>
            </dropdown-menu-trigger>
            <dropdown-menu-content align="end">
                {{-- Below lg the topbar has no room for Tools and the theme toggle: they move into this menu. --}}
                <admin-mobile-only>
                    @include('admin.common.navbar-tools', ['itemClass' => 'min-h-[44px]'])
                    <dropdown-menu-item as-child>
                        <button type="button" data-theme-toggle class="min-h-[44px]">
                            <span class="dark:hidden"><x-ui.icon name="moon" :class="$menuIconClass" /></span><span class="hidden dark:inline"><x-ui.icon name="sun" :class="$menuIconClass" /></span>{{ trans('admin.label.toggle_theme') }}
                        </button>
                    </dropdown-menu-item>
                    <div class="my-1 border-t"></div>
                </admin-mobile-only>
                <dropdown-menu-item as-child>
                    {{-- Opens the own record in the profile modal of master.blade.php; the href keeps the edit page. --}}
                    <modal-record-link
                        modal="profile"
                        item-id="{{ $adminUser->id }}"
                        href="{{ url(admin_resolve_route('/edit/adminusers/'.$adminUser->id)) }}"
                        class="max-lg:min-h-[44px]"
                    >
                        <x-ui.icon name="user" :class="$menuIconClass" />{{ trans('admin.label.profile') }}
                    </modal-record-link>
                </dropdown-menu-item>
                <form method="POST" action="{{ route('admin_logout') }}">
                    @csrf
                    {{-- Keep the menu open on select: closing it unmounts the button before the click submits the form. --}}
                    <dropdown-menu-item as-child v-on:select.prevent>
                        <button type="submit" class="max-lg:min-h-[44px]">
                            <x-ui.icon name="sign-out-alt" :class="$menuIconClass" />{{ trans('admin.label.logout') }}
                        </button>
                    </dropdown-menu-item>
                </form>
            </dropdown-menu-content>
        </dropdown-menu>
    </div>
</header>
