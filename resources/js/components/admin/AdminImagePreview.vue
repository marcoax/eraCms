<script setup lang="ts">
import { Dialog, DialogTrigger, DialogContent, DialogTitle, DialogClose } from './ui/dialog';

/** Previews a gallery image in the admin dialog without leaving the edit page. */
defineProps<{
    src: string;
    title: string;
    label: string;
    closeLabel: string;
    /** Shows this image as the trigger instead of the eye icon. */
    thumbnail?: string;
    /** Stretches the thumbnail to a square filling its container, as in the Media tab gallery. */
    tile?: boolean;
}>();
</script>

<template>
  <Dialog>
    <DialogTrigger
      type="button"
      :aria-label="label"
      :class="thumbnail ? ['shrink-0 cursor-zoom-in rounded-md', { 'block w-full': tile }] : undefined"
    >
      <img
        v-if="thumbnail"
        :src="thumbnail"
        alt=""
        :class="['block rounded-md object-cover', tile ? 'aspect-square w-full bg-muted' : 'size-10 border border-input']"
      >
      <i
        v-else
        class="fa-solid fa-eye"
        aria-hidden="true"
      />
    </DialogTrigger>
    <DialogContent
      class="top-1/2 max-w-5xl -translate-y-1/2"
      :aria-describedby="undefined"
    >
      <div class="modal-header">
        <DialogTitle class="modal-title min-w-0 truncate">
          {{ title }}
        </DialogTitle>
        <DialogClose
          type="button"
          class="btn-close size-[44px]"
          :aria-label="closeLabel"
        />
      </div>
      <div class="modal-body">
        <img
          :src="src"
          :alt="title"
          class="mx-auto block max-h-[calc(100dvh-10rem)] max-w-full object-contain"
        >
      </div>
    </DialogContent>
  </Dialog>
</template>
