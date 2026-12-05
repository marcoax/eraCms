<script setup>
import AdminTooltip from '../AdminTooltip.vue';

defineProps({ inputClass: { type: String, default: '' } });
const emit = defineEmits(['copy']);
</script>

<template>
  <AdminTooltip
    :text="$t('admin.label.copy_to_clipboard')"
    side="left"
  >
    <button
      type="button"
      class="ms-auto"
      :class="inputClass"
      :aria-label="$t('admin.label.copy_to_clipboard')"
      @click.stop.prevent="emit('copy', $event.target)"
    >
      <i class="fas fa-clipboard" />
    </button>
  </AdminTooltip>
</template>
