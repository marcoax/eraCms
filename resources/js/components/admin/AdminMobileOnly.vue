<script setup lang="ts">
import { useAdminSidebar } from '../composable/useAdminSidebar';

/** Renders its content only below the admin desktop breakpoint, so hidden menu items never take part in keyboard navigation. */
const { isDesktop } = useAdminSidebar();
</script>

<template>
  <slot v-if="!isDesktop" />
</template>
