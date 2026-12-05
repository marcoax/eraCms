<script setup>
import { mediaDisplayName, mediaMeta } from '../repository/Filemanager.js';
import MediaThumb from './MediaThumb.vue';
defineProps({ media: { type: Object, required: true }, disabled: { type: Boolean, default: false }, editable: { type: Boolean, default: true } });
const emit = defineEmits(['details']);
</script>

<template>
  <div class="flex min-w-0 items-center gap-3 text-[13px] text-muted-foreground max-md:min-h-[44px] max-md:w-full">
    <media-thumb
      :media="media"
      class="size-[44px] rounded-lg text-base md:size-7 md:rounded-md md:text-xs"
    />
    <span class="min-w-0 flex-1 truncate max-md:hidden">
      {{ $t('admin.file_manager.selected') }}
      <span class="font-medium text-foreground">{{ mediaDisplayName(media) }}</span>
    </span>
    <span class="flex min-w-0 flex-1 flex-col md:hidden">
      <span class="truncate text-[15px] font-medium text-foreground">{{ mediaDisplayName(media) }}</span>
      <span class="truncate font-mono text-xs uppercase">{{ mediaMeta(media) }}</span>
    </span>
    <button
      v-if="editable"
      type="button"
      class="filemanager-details-toggle md:hidden"
      :aria-disabled="disabled ? 'true' : null"
      @click="!disabled && emit('details')"
    >
      <i
        class="fas fa-pen text-[11px]"
        aria-hidden="true"
      />{{ $t('admin.file_manager.details') }}
    </button>
  </div>
</template>
