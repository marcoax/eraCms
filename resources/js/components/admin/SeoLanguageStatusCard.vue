<script setup lang="ts">
import { ref } from 'vue';
import { useSeoLanguageStatus, type SeoLocaleFields } from './composable/useSeoLanguageStatus';

/** Read-only SEO language statuses of a form without a language selector (a single locale). */
const props = defineProps<{
    locales: Record<string, SeoLocaleFields>;
    locale: string;
}>();
const emit = defineEmits<{ select: [locale: string] }>();
const root = ref<HTMLElement | null>(null);
const { statuses } = useSeoLanguageStatus(props.locales, root);
</script>

<template>
  <section
    ref="root"
    class="flex min-w-0 flex-col gap-3 rounded-lg border border-input bg-card p-4"
    :aria-label="$t('admin.seo.language_status')"
  >
    <h3 class="m-0 text-sm font-semibold text-foreground">
      {{ $t('admin.seo.language_status') }}
    </h3>
    <div class="flex flex-col gap-2">
      <button
        v-for="(fields, code) in locales"
        :key="code"
        type="button"
        :aria-pressed="locale === code"
        class="flex min-h-11 min-w-0 items-center justify-between gap-3 rounded-md border border-input px-3 py-2 text-left text-sm focus-visible:outline-2 focus-visible:outline-ring"
        :class="locale === code ? 'bg-accent font-semibold text-accent-foreground' : 'bg-card text-foreground hover:bg-accent'"
        @click="emit('select', code)"
      >
        <span>{{ fields.label }}</span>
        <span
          class="rounded-full border border-input px-2 py-1 text-xs"
          aria-live="polite"
        >{{ $t(`admin.seo.status.${statuses[code]}`) }}</span>
      </button>
    </div>
  </section>
</template>
