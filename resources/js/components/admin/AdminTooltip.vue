<script setup lang="ts">
import type { TooltipContentProps } from 'reka-ui';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from './ui/tooltip';

defineOptions({ inheritAttrs: false });
withDefaults(defineProps<{ text: string; side?: TooltipContentProps['side']; disabled?: boolean }>(), { side: 'bottom', disabled: false });
</script>

<template>
  <TooltipProvider :delay-duration="300">
    <Tooltip :disabled="disabled">
      <TooltipTrigger
        as-child
        v-bind="$attrs"
      >
        <slot />
      </TooltipTrigger>
      <TooltipContent :side="side">
        {{ text }}
      </TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>
