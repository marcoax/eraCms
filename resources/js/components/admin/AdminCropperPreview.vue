<script setup lang="ts">
import { ref } from 'vue';
import { Dialog, DialogTrigger, DialogContent, DialogTitle, DialogClose } from './ui/dialog';

const props = defineProps({
    cropperKey: { type: String, required: true },
    title: { type: String, required: true },
    closeLabel: { type: String, required: true },
});
const previewSrc = ref('');

function onOpenChange(open: boolean): void {
    if (!open) {
        previewSrc.value = '';
        return;
    }
    document.getElementById(`cropper-preview-${props.cropperKey}`)?.dispatchEvent(new Event('cropper-preview'));
    previewSrc.value = (document.getElementById(`cropper-data-${props.cropperKey}`) as HTMLInputElement).value;
}
</script>

<template>
  <Dialog @update:open="onOpenChange">
    <DialogTrigger
      :id="`cropper-preview-${cropperKey}`"
      :aria-label="title"
      type="button"
      class="btn btn-outline"
    >
      <slot />
    </DialogTrigger>
    <DialogContent
      :id="`cropper-preview-modal-${cropperKey}`"
      :aria-describedby="undefined"
    >
      <div class="modal-header">
        <DialogTitle class="modal-title">
          {{ title }}
        </DialogTitle>
        <DialogClose
          type="button"
          class="btn-close"
          :aria-label="closeLabel"
        />
      </div>
      <div class="modal-body">
        <img
          :id="`cropper-preview-image-${cropperKey}`"
          :src="previewSrc || undefined"
          :alt="title"
          class="block mx-auto max-w-full h-auto cropper-preview"
        >
      </div>
    </DialogContent>
  </Dialog>
</template>
