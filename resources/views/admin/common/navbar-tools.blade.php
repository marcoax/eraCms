{{-- Tools entries for a dropdown-menu-content: the desktop Tools menu and, below lg, the avatar menu. --}}
@foreach ($adminTools as $adminToolItem)
    <dropdown-menu-item as-child>
        <a href="{{ $adminToolItem['url'] }}" class="{{ $itemClass ?? '' }}">
            <x-ui.icon :name="$adminToolItem['icon']" :class="$menuIconClass" />{{ $adminToolItem['title'] }}
        </a>
    </dropdown-menu-item>
@endforeach
