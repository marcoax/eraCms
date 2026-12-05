<script setup>
import AdminTooltip from '../AdminTooltip.vue';

defineProps({ inputClass: { type: String, default: '' } });
const emit = defineEmits(['reset']);
</script>

<template>
  <AdminTooltip
    :text="$t('admin.label.clear')"
    side="left"
  >
    <button
      type="button"
      class="ms-auto"
      :class="inputClass"
      :aria-label="$t('admin.label.clear')"
      @click="emit('reset', $event.target.valueAsNumber)"
    >
      <i class="fas fa-eraser" />
    </button>
  </AdminTooltip>
</template>
