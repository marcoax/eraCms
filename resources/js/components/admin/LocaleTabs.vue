<script setup lang="ts">
import { computed, ref } from 'vue';
import { Tabs, TabsList, TabsTrigger } from './ui/tabs';
import { useSeoLanguageStatus, type SeoLocaleFields, type SeoStatus } from './composable/useSeoLanguageStatus';

/**
 * The single language selector of the admin forms: one translation visible at a time.
 * The panels are `tabs-content` with `force-mount` in the default slot, so every locale
 * stays in the DOM and the form posts all of them; without panels it is the bare selector.
 * The slot receives the selected `locale`, for content that follows it (the SEO Suggestion panel);
 * the `actions` slot sits in the card header and receives the same props.
 * With `seoStatuses` (the SEO tab) every language shows its live SEO status.
 */
const props = withDefaults(defineProps<{
    /** Locale code to display label, the default locale first. */
    locales: Record<string, string>;
    /** Accessible name of the selector. */
    label: string;
    /** Turns the selector into the header of a card holding the panels. */
    heading?: string;
    /** Supporting copy below the card heading. */
    description?: string;
    /** Locale code to its SEO status fields; set only on the SEO tab. */
    seoStatuses?: Record<string, SeoLocaleFields>;
}>(), { heading: '', description: '', seoStatuses: undefined });

const selected = defineModel<string>();
const locale = computed({
    get: () => selected.value || Object.keys(props.locales)[0],
    set: (value: string) => { selected.value = value; },
});
const header = ref<HTMLElement | null>(null);
const { statuses } = useSeoLanguageStatus(props.seoStatuses ?? {}, header);
const statusDot: Record<SeoStatus, string> = { complete: 'bg-success', incomplete: 'bg-warning', missing: 'bg-destructive', hidden: 'bg-muted-foreground' };
const selectLocale = (code: string): void => { locale.value = code; };
</script>

<template>
  <Tabs
    v-model="locale"
    variant="segmented"
    :class="heading ? 'gap-0 rounded-lg border border-input bg-card' : 'gap-4'"
  >
    <div
      v-if="heading || $slots.actions"
      class="flex min-w-0 flex-wrap items-start justify-between gap-3"
      :class="{ 'px-4 pt-4': heading }"
    >
      <div
        v-if="heading"
        class="flex min-w-0 flex-col gap-1"
      >
        <h2 class="m-0 text-base font-semibold text-foreground">
          {{ heading }}
        </h2>
        <p
          v-if="description"
          class="m-0 text-sm text-muted-foreground"
        >
          {{ description }}
        </p>
      </div>
      <slot
        name="actions"
        :locale="locale"
        :select-locale="selectLocale"
      />
    </div>
    <div
      ref="header"
      class="flex min-w-0"
      :class="{ 'border-b border-input px-4 py-3': heading }"
    >
      <TabsList
        :aria-label="label"
        class="max-w-full"
        :class="seoStatuses ? 'flex-wrap' : 'overflow-x-auto'"
      >
        <TabsTrigger
          v-for="(name, code) in locales"
          :key="code"
          :value="code"
          :title="name"
          class="min-w-[44px] shrink-0 px-3 text-xs"
          :class="seoStatuses ? 'min-h-[44px] h-auto whitespace-normal py-2' : 'h-[44px] sm:h-9 sm:min-w-0 md:h-9 any-pointer-coarse:h-[44px] any-pointer-coarse:min-w-[44px]'"
        >
          <span class="font-mono uppercase">{{ code }}</span>
          <template v-if="statuses[code]">
            <span>{{ name }}</span>
            <span
              class="size-2 shrink-0 rounded-full"
              :class="statusDot[statuses[code]]"
              aria-hidden="true"
            />
            <span
              class="seo-status"
              aria-live="polite"
            >{{ $t(`admin.seo.status.${statuses[code]}`) }}</span>
          </template>
        </TabsTrigger>
      </TabsList>
    </div>
    <div
      v-if="$slots.default"
      class="flex min-w-0 flex-col gap-4"
      :class="{ 'p-4': heading }"
    >
      <slot
        :locale="locale"
        :select-locale="selectLocale"
      />
    </div>
  </Tabs>
</template>
