<script setup lang="ts">
import type { TabsRootEmits, TabsRootProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import type { TabsVariant } from './context';
import { reactiveOmit } from '@vueuse/core';
import { TabsRoot, useForwardPropsEmits } from 'reka-ui';
import { toRef } from 'vue';
import { cn } from '../../../../admin/lib/utils';
import { provideTabsVariant } from './context';

defineOptions({ name: 'AdminTabs' });

const props = withDefaults(defineProps<TabsRootProps & { class?: HTMLAttributes['class']; variant?: TabsVariant }>(), { class: undefined, variant: 'pill' });
const emits = defineEmits<TabsRootEmits>();
const forwarded = useForwardPropsEmits(reactiveOmit(props, 'class', 'variant'), emits);
provideTabsVariant(toRef(props, 'variant'));
</script>

<template>
  <TabsRoot
    v-slot="slotProps"
    data-slot="tabs"
    v-bind="forwarded"
    :class="cn('flex flex-col gap-2', props.class)"
  >
    <slot v-bind="slotProps" />
  </TabsRoot>
</template>
