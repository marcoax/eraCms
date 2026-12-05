<script setup lang="ts">
import { watch } from 'vue';
import { Sheet, SheetContent, SheetTitle } from './ui/sheet';
import { useAdminSidebar } from '../composable/useAdminSidebar';

const { isDesktop, isCollapsed, isDrawerOpen } = useAdminSidebar();

/** Resizing the window up to desktop closes the drawer, so it never stays open behind the column. */
watch(isDesktop, () => {
    isDrawerOpen.value = false;
});

/** Following a link leaves the page, so the drawer closes with it. */
function closeOnNavigation(event: MouseEvent): void {
    if ((event.target as Element | null)?.closest('a[href]')) {
        isDrawerOpen.value = false;
    }
}
</script>

<template>
  <aside
    v-if="isDesktop"
    id="admin-sidebar"
    :data-collapsed="isCollapsed || null"
    :class="[
      'group/sidebar sticky top-0 flex h-dvh flex-col overflow-x-hidden overflow-y-auto border-r bg-card px-[14px] py-[20px] transition-[width] duration-200',
      isCollapsed ? 'w-[68px]' : 'w-[240px]',
    ]"
  >
    <slot />
  </aside>
  <Sheet
    v-else
    v-model:open="isDrawerOpen"
  >
    <SheetContent
      id="admin-sidebar"
      class="group/sidebar overflow-y-auto px-[14px] py-[20px]"
      :aria-describedby="undefined"
      @click="closeOnNavigation"
    >
      <SheetTitle class="sr-only">
        {{ $t('admin.label.menu') }}
      </SheetTitle>
      <slot />
    </SheetContent>
  </Sheet>
</template>
