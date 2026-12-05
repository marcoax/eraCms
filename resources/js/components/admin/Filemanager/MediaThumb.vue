<script setup>
import CoverIcon from './CoverComponent.vue';
defineProps({ media: { type: Object, required: true } });
</script>

<template>
  <span class="flex shrink-0 items-center justify-center overflow-hidden bg-muted text-muted-foreground">
    <img
      v-if="media.media_type === 'images'"
      class="size-full object-cover"
      :src="media.cover_image"
      alt=""
    >
    <cover-icon
      v-else
      :icon="media.icon"
    />
  </span>
</template>
