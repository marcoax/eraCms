<script setup>
import { computed } from 'vue';
import { mediaDisplayName, mediaMeta } from '../repository/Filemanager.js';
import MediaThumb from './MediaThumb.vue';
const props = defineProps({ media: { type: Object, required: true }, selected: { type: Boolean, default: false }, disabled: { type: Boolean, default: false }, deletable: { type: Boolean, default: true } });
const emit = defineEmits(['select', 'delete']);
const displayName = computed(() => mediaDisplayName(props.media));
</script>

<template>
  <div
    class="thumbnail-item relative min-w-0"
    :class="{ active: selected }"
  >
    <button
      type="button"
      class="filemanager-tile"
      :aria-label="displayName"
      :aria-pressed="selected"
      :aria-disabled="disabled ? 'true' : null"
      @click="!disabled && emit('select', String(media.id))"
    >
      <span class="relative block w-full overflow-hidden rounded-lg md:rounded-md">
        <media-thumb
          :media="media"
          class="aspect-square w-full text-2xl md:aspect-[4/3]"
        />
        <span
          class="filemanager-check"
          aria-hidden="true"
        ><i class="fas fa-check" /></span>
        <span class="filemanager-ext">{{ media.file_ext }}</span>
      </span>
      <span
        class="w-full truncate px-0.5 text-left text-[13px] font-medium max-md:hidden"
        :title="displayName"
      >{{ displayName }}</span>
      <span class="w-full truncate px-0.5 text-left font-mono text-[11.5px] uppercase text-muted-foreground max-md:hidden">{{ mediaMeta(media) }}</span>
    </button>
    <button
      v-if="deletable"
      type="button"
      class="filemanager-tile-delete"
      data-delete-media
      :title="$t('admin.file_manager.delete_media')"
      :aria-label="`${$t('admin.file_manager.delete_media')}: ${displayName}`"
      :aria-disabled="disabled ? 'true' : null"
      @click="!disabled && emit('delete', media)"
    >
      <i
        class="fas fa-trash"
        aria-hidden="true"
      />
    </button>
  </div>
</template>
