<script setup>
import { computed } from 'vue';

/** The live length of a seo field: a 3px bar, a one-line hint and `n / max` in mono. */
const props = defineProps({
  count: { type: Number, required: true },
  max: { type: Number, required: true },
  level: { type: String, required: true },
  fill: { type: Number, required: true },
  hint: { type: String, default: '' },
  hintId: { type: String, default: '' },
});

const barColor = computed(() => ({ short: 'bg-warning', over: 'bg-destructive', ok: 'bg-primary' })[props.level] ?? '');
</script>

<template>
  <div class="mt-1.5 flex flex-col gap-1.5">
    <div
      class="h-[3px] overflow-hidden rounded-full bg-input"
      aria-hidden="true"
    >
      <div
        class="seo-counter-bar h-full rounded-full transition-[width]"
        :class="barColor"
        :data-level="level"
        :style="{ width: `${fill}%` }"
      />
    </div>
    <div class="flex items-start justify-between gap-3 text-xs text-muted-foreground">
      <p
        :id="hintId || undefined"
        class="m-0 min-w-0"
      >
        {{ hint }}
      </p>
      <div class="flex shrink-0 items-center gap-2">
        <span
          class="seo-counter font-mono tabular-nums"
          :class="{ 'text-destructive': level === 'over' }"
        >{{ count }} / {{ max }}</span>
        <slot />
      </div>
    </div>
  </div>
</template>
