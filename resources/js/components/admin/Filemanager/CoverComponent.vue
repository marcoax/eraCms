<script setup>
import { computed } from 'vue';
const props = defineProps({ icon: { type: String, default: '' } });
/** Sized by the parent's font size. */
const iconClass = computed(() => ({ pdf: 'fas fa-file-pdf', zip: 'fas fa-file-archive' })[props.icon] ?? 'fas fa-file');
</script>

<template>
  <i
    :class="iconClass"
    aria-hidden="true"
  />
</template>
