<script setup lang="ts">
import type GridMode from '../types/gridModeTerm';

withDefaults(defineProps<{ mode?: GridMode }>(), { mode: 'list' });
const emit = defineEmits<{ updateMode: [mode: GridMode] }>();
const modes = ['list', 'grid'] as const;
</script>

<template>
  <div class="flex flex-wrap gap-2">
    <button
      v-for="layout in modes"
      :key="layout"
      type="button"
      class="min-h-11 rounded-pill border border-ink-500 px-4 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      :class="mode === layout ? 'bg-surface-inverse text-surface-inverse-foreground' : 'bg-surface text-primary'"
      :aria-pressed="mode === layout"
      @click="emit('updateMode', layout)"
    >
      {{ $t('store.product.layout.' + layout) }}
    </button>
  </div>
</template>
