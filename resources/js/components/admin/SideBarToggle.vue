<script setup lang="ts">
import { useAdminSidebar } from '../composable/useAdminSidebar';

/** Topbar sidebar button: collapses the sidebar on desktop, opens the drawer as a hamburger on mobile. */
const { isDesktop, isCollapsed, isDrawerOpen } = useAdminSidebar();
</script>

<template>
  <button
    v-if="isDesktop"
    type="button"
    class="flex size-[38px] shrink-0 cursor-pointer items-center justify-center rounded-md text-muted-foreground hover:bg-muted"
    aria-controls="admin-sidebar"
    :aria-expanded="!isCollapsed"
    :aria-label="isCollapsed ? $t('admin.label.expand_sidebar') : $t('admin.label.collapse_sidebar')"
    @click="isCollapsed = !isCollapsed"
  >
    <i :class="['fas', isCollapsed ? 'fa-angles-right' : 'fa-angles-left']" />
  </button>
  <button
    v-else
    type="button"
    class="flex size-[44px] shrink-0 cursor-pointer items-center justify-center rounded-md text-lg hover:bg-muted"
    aria-controls="admin-sidebar"
    :aria-expanded="isDrawerOpen"
    :aria-label="$t('admin.label.menu')"
    @click="isDrawerOpen = true"
  >
    <i class="fas fa-bars" />
  </button>
</template>
