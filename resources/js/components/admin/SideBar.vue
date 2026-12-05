<template>
  <side-bar-items
    v-for="(item, index) in items"
    :key="index"
    :current-section="currentSection"
    :item="item"
  />
</template>
<script lang="ts">
import SideBarItems from './SideBarItems.vue';

type SidebarItem = InstanceType<typeof SideBarItems>['$props']['item'];

/** The mobile drawer remounts the menu on every opening: the items are fetched once per page. */
let cachedItems: SidebarItem[] | null = null;
</script>

<script setup lang="ts">
import { ref } from 'vue';
import { adminRequest } from '../../admin/admin-request';
import { adminServerPath } from '../../admin/admin-globals';

const items = ref<SidebarItem[] | null>(cachedItems);
const currentSection = sectionFromUrl();

if (!cachedItems) {
    adminRequest<SidebarItem[]>({ url: `${adminServerPath()}/api/nav-bar` })
        .then((result) => {
            if (result.ok) {
                items.value = cachedItems = result.data;
            }
        });
}

/** The section is the last path segment, or the one before it when the last is a record id. */
function sectionFromUrl(): string | null {
    const segments = window.location.pathname.split(/[//]+/);
    const last = segments.pop() as string;

    return isNaN(Number(last)) ? last : (segments.pop() ?? null);
}
</script>
