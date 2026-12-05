<script setup lang="ts">
import type { DropdownMenuItemEmits, DropdownMenuItemProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { DropdownMenuItem, useForwardPropsEmits } from 'reka-ui';
import { cn } from '../../../../admin/lib/utils';

const props = defineProps<DropdownMenuItemProps & { class?: HTMLAttributes['class'] }>();
const emits = defineEmits<DropdownMenuItemEmits>();
const forwarded = useForwardPropsEmits(reactiveOmit(props, 'class'), emits);
</script>

<template>
  <DropdownMenuItem
    data-slot="dropdown-menu-item"
    v-bind="forwarded"
    :class="cn('dropdown-item', props.class)"
  >
    <slot />
  </DropdownMenuItem>
</template>
