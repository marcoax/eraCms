<script setup lang="ts">
import type { TabsTriggerProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { TabsTrigger, useForwardProps } from 'reka-ui';
import { ref } from 'vue';
import { cn } from '../../../../admin/lib/utils';
import { injectTabsVariant } from './context';

const props = defineProps<TabsTriggerProps & { class?: HTMLAttributes['class'] }>();
const forwarded = useForwardProps(reactiveOmit(props, 'class'));
const variant = injectTabsVariant(ref('pill'));
</script>

<template>
  <TabsTrigger
    data-slot="tabs-trigger"
    v-bind="forwarded"
    :data-tab-value="String(props.value)"
    :class="cn(
      {
        pill: 'btn btn-default max-w-full flex-auto px-[2em] shadow-md sm:flex-none data-[state=active]:border-input data-[state=active]:bg-accent data-[state=active]:font-semibold data-[state=active]:text-accent-foreground',
        underline: 'flex h-[44px] shrink-0 cursor-pointer items-center gap-2 border-b-2 border-transparent px-3.5 font-medium whitespace-nowrap text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring lg:h-[42px] any-pointer-coarse:h-[44px] data-[state=active]:border-primary data-[state=active]:text-accent-foreground',
        segmented: 'flex h-[38px] cursor-pointer items-center justify-center gap-2 rounded-sm px-3.5 font-medium whitespace-nowrap text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring disabled:cursor-wait disabled:opacity-60 md:h-[32px] any-pointer-coarse:h-[44px] data-[state=active]:bg-accent data-[state=active]:font-semibold data-[state=active]:text-accent-foreground',
      }[variant],
      props.class,
    )"
  >
    <slot />
  </TabsTrigger>
</template>
