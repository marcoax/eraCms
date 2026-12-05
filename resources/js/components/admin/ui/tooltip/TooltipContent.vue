<script setup lang="ts">
import type { TooltipContentEmits, TooltipContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { TooltipArrow, TooltipContent, TooltipPortal, useForwardPropsEmits } from 'reka-ui';
import { cn } from '../../../../admin/lib/utils';

const props = withDefaults(defineProps<TooltipContentProps & { class?: HTMLAttributes['class'] }>(), { class: undefined, sideOffset: 4 });
const emits = defineEmits<TooltipContentEmits>();
const delegatedProps = reactiveOmit(props, 'class');
const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <TooltipPortal>
    <TooltipContent
      data-slot="tooltip-content"
      v-bind="forwarded"
      :class="cn('z-[1100] max-w-xs rounded-md bg-primary px-3 py-1.5 text-xs text-primary-foreground shadow-md', props.class)"
    >
      <slot />
      <TooltipArrow class="fill-primary" />
    </TooltipContent>
  </TooltipPortal>
</template>
