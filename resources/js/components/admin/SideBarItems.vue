<script setup lang="ts">
import { computed, ref } from 'vue';
import AdminTooltip from './AdminTooltip.vue';
import SideBarLink from './SideBarLink.vue';
import { sidebarItemClass, useAdminSidebar } from '../composable/useAdminSidebar';

type NavLink = { title: string; url: string; iconClass: string; target: string | null; section: string };

const props = defineProps<{
    item: NavLink & { sectionTitle: string; submenu: NavLink[]; startClosed?: boolean };
    currentSection: string | null;
}>();

const { isIconOnly } = useAdminSidebar();

const toggleLabel = computed(() => props.item.sectionTitle || props.item.title);

const open = ref(!props.item.startClosed && (
    props.item.section === props.currentSection ||
    props.item.submenu.some((subItem) => subItem.section === props.currentSection)
));
</script>

<template>
  <li v-if="item.sectionTitle || item.startClosed || item.submenu.length">
    <AdminTooltip
      :text="toggleLabel"
      side="right"
      :disabled="!isIconOnly"
    >
      <button
        type="button"
        :class="sidebarItemClass(false, isIconOnly)"
        :aria-expanded="open"
        @click="open = !open"
      >
        <i :class="[item.iconClass, 'w-[16px] shrink-0 text-center text-muted-foreground']" />
        <span :class="{ 'sr-only': isIconOnly }">{{ toggleLabel }}</span>
        <i
          v-if="!isIconOnly"
          :class="['fas fa-chevron-down ml-auto text-[10px] text-muted-foreground transition-transform', { 'rotate-180': open }]"
        />
      </button>
    </AdminTooltip>
    <ul
      v-if="open"
      :class="['flex flex-col gap-[2px]', { 'ps-[16px]': !isIconOnly }]"
    >
      <SideBarLink
        v-for="link in [item, ...item.submenu]"
        :key="link.section"
        :href="link.url"
        :icon="link.iconClass"
        :label="link.title"
        :target="link.target"
        :active="link.section === currentSection"
      />
    </ul>
  </li>
  <SideBarLink
    v-else
    :href="item.url"
    :icon="item.iconClass"
    :label="item.title"
    :target="item.target"
    :active="item.section === currentSection"
  />
</template>
