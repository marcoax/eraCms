{{-- Desktop column or mobile drawer: AdminSidebar.vue decides, SideBarToggle.vue in the topbar drives it. --}}
<admin-sidebar>
    <a
        href="{{ route('admin_dashboard') }}"
        class="mb-[20px] flex h-[32px] shrink-0 items-center px-[10px] group-data-[collapsed]/sidebar:invisible"
    >
        <x-admin.ui.logo class="h-[28px]" />
    </a>
    <nav>
        <ul class="flex flex-col gap-[2px]">
            <side-bar-link
                href="{{ URL::to('/') }}"
                icon="fas fa-globe"
                label="{{ trans('admin.label.go_to_site') }}"
                target="_new"
            ></side-bar-link>
            <side-bar-link
                href="{{ route('admin_dashboard') }}"
                icon="fas fa-th"
                label="{{ trans('admin.label.dashboard') }}"
                @if (request()->routeIs('admin_dashboard')) active @endif
            ></side-bar-link>
            <side-bar-component></side-bar-component>
        </ul>
    </nav>
    <div class="mt-auto shrink-0 px-[10px] pt-[20px] text-[12px] whitespace-nowrap text-muted-foreground group-data-[collapsed]/sidebar:hidden">
        {{ config('eraCms.admin.option.title') }} {{ App::VERSION() }} · PHP {{ phpversion() }}
    </div>
</admin-sidebar>
