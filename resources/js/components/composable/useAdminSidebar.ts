import { computed, ref } from 'vue';
import { createSharedComposable, useMediaQuery, useStorage } from '@vueuse/core';

/** `localStorage` key remembering whether the desktop sidebar is collapsed to icons. */
export const SIDEBAR_COLLAPSED_KEY = 'admin-sidebar-collapsed';

/** Tailwind `lg`: from here the sidebar is a column, below it a drawer. */
const DESKTOP_QUERY = '(min-width: 1024px)';

/**
 * State shared by the admin sidebar and its topbar toggle: the desktop collapse,
 * stored in `localStorage`, and the mobile drawer.
 */
export const useAdminSidebar = createSharedComposable(() => {
    const isDesktop = useMediaQuery(DESKTOP_QUERY);
    const isCollapsed = useStorage(SIDEBAR_COLLAPSED_KEY, false);
    const isDrawerOpen = ref(false);

    /** Labels give way to tooltips only in the collapsed desktop column, never in the drawer. */
    const isIconOnly = computed(() => isDesktop.value && isCollapsed.value);

    return { isDesktop, isCollapsed, isDrawerOpen, isIconOnly };
});

/**
 * Classes of a sidebar entry, link or submenu toggle alike.
 */
export function sidebarItemClass(isActive: boolean, isIconOnly: boolean): (string | Record<string, boolean>)[] {
    return [
        'flex h-[44px] w-full shrink-0 cursor-pointer items-center gap-[10px] rounded-md px-[10px] text-left whitespace-nowrap transition-colors lg:h-[36px]',
        isActive ? 'bg-accent font-medium text-primary' : 'hover:bg-muted',
        { 'justify-center': isIconOnly },
    ];
}
