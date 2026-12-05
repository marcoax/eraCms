<script setup lang="ts">
import AdminTooltip from './AdminTooltip.vue';
import { sidebarItemClass, useAdminSidebar } from '../composable/useAdminSidebar';

/** One sidebar menu entry: icon plus label, the label becomes a tooltip when the desktop sidebar is collapsed. */
withDefaults(defineProps<{ href: string; icon: string; label: string; active?: boolean; target?: string | null }>(), {
    active: false,
    target: null,
});

const { isIconOnly } = useAdminSidebar();
</script>

<template>
  <li>
    <AdminTooltip
      :text="label"
      side="right"
      :disabled="!isIconOnly"
    >
      <a
        :href="href"
        :target="target || undefined"
        :class="sidebarItemClass(active, isIconOnly)"
        :aria-current="active ? 'page' : undefined"
      >
        <i :class="[icon, 'w-[16px] shrink-0 text-center', active ? 'text-primary' : 'text-muted-foreground']" />
        <span :class="{ 'sr-only': isIconOnly }">{{ label }}</span>
      </a>
    </AdminTooltip>
  </li>
</template>
