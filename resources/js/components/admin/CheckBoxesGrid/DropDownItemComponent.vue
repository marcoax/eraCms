<script setup lang="ts">
import { DropdownMenuItem } from '../ui/dropdown-menu';

defineProps<{ status: boolean }>();
const emit = defineEmits<{ action: [status: boolean] }>();
</script>

<template>
  <DropdownMenuItem @select="emit('action', status)">
    <slot />
  </DropdownMenuItem>
</template>
