<script setup lang="ts">
import type { TabsListProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { TabsList } from 'reka-ui';
import { ref } from 'vue';
import { cn } from '../../../../admin/lib/utils';
import { injectTabsVariant } from './context';

const props = defineProps<TabsListProps & { class?: HTMLAttributes['class'] }>();
const delegatedProps = reactiveOmit(props, 'class');
const variant = injectTabsVariant(ref('pill'));
</script>

<template>
  <TabsList
    data-slot="tabs-list"
    v-bind="delegatedProps"
    :class="cn(
      {
        pill: 'flex flex-wrap items-center gap-[0.2em] pb-[2em]',
        underline: 'flex items-center gap-1 overflow-x-auto shadow-[inset_0_-1px_0_var(--color-border)]',
        segmented: 'flex items-center gap-0.5 rounded-md border border-input bg-card p-[3px]',
      }[variant],
      props.class,
    )"
  >
    <slot />
  </TabsList>
</template>
