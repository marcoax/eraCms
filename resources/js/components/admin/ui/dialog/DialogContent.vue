<script setup lang="ts">
import type { DialogContentEmits, DialogContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { DialogContent, DialogOverlay, DialogPortal, useForwardPropsEmits } from 'reka-ui';
import { cn } from '../../../../admin/lib/utils';

defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<DialogContentProps & { class?: HTMLAttributes['class'] }>(), { class: '' });
const emits = defineEmits<DialogContentEmits>();
const forwarded = useForwardPropsEmits(reactiveOmit(props, 'class'), emits);
</script>

<template>
  <DialogPortal>
    <DialogOverlay
      data-slot="dialog-overlay"
      class="modal-backdrop"
    />
    <DialogContent
      data-slot="dialog-content"
      v-bind="{ ...forwarded, ...$attrs }"
      :class="cn('modal-dialog modal-content', props.class)"
    >
      <slot />
    </DialogContent>
  </DialogPortal>
</template>
