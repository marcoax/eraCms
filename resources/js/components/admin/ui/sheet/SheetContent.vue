<script setup lang="ts">
import type { DialogContentEmits, DialogContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { DialogContent, DialogOverlay, DialogPortal, useForwardPropsEmits } from 'reka-ui';
import { cn } from '../../../../admin/lib/utils';

/** Drawer (sheet): 280px full-height panel over a dimmed backdrop, built on the reka Dialog; `side` picks the edge. */
defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<DialogContentProps & { class?: HTMLAttributes['class']; side?: 'left' | 'right' }>(), { class: '', side: 'left' });
const emits = defineEmits<DialogContentEmits>();
const forwarded = useForwardPropsEmits(reactiveOmit(props, 'class', 'side'), emits);
const sideClasses = {
    left: 'left-0 data-[state=open]:slide-in-from-left data-[state=closed]:slide-out-to-left',
    right: 'right-0 data-[state=open]:slide-in-from-right data-[state=closed]:slide-out-to-right',
};
</script>

<template>
  <DialogPortal>
    <DialogOverlay
      data-slot="sheet-overlay"
      class="fixed inset-0 z-[1040] bg-overlay data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=closed]:animate-out data-[state=closed]:fade-out-0"
    />
    <DialogContent
      data-slot="sheet-content"
      v-bind="{ ...forwarded, ...$attrs }"
      :class="cn('fixed inset-y-0 z-[1041] flex h-dvh w-[280px] max-w-[calc(100vw-2rem)] flex-col bg-card text-card-foreground shadow-modal outline-none data-[state=open]:animate-in data-[state=closed]:animate-out', sideClasses[side], props.class)"
    >
      <slot />
    </DialogContent>
  </DialogPortal>
</template>
