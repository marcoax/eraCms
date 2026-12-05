<script setup lang="ts">
import type { TabsContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { TabsContent } from 'reka-ui';
import { cn } from '../../../../admin/lib/utils';

const props = defineProps<TabsContentProps & { class?: HTMLAttributes['class'] }>();
const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <TabsContent
    data-slot="tabs-content"
    v-bind="delegatedProps"
    :data-tab-value="String(props.value)"
    :class="cn('flex-1 p-3 [.card>&]:p-0 data-[state=inactive]:hidden focus-visible:outline-2 focus-visible:outline-ring', props.class)"
  >
    <slot />
  </TabsContent>
</template>
