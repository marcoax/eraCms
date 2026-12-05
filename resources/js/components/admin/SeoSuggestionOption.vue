<script setup lang="ts">
import { ref } from 'vue';
import SeoCharsCounter from '../BaseComponent/SeoCharsCounter.vue';
import useCharsCounter from '../composable/useCharsCounter.js';
import type { SeoSuggestionOption } from './composable/useSeoSuggestion';

/** One SEO Suggestion as an editable card: the operator may retouch it before applying it. */
const props = defineProps<{
    option: SeoSuggestionOption;
    number: number;
    titleMaxLength: number;
    descriptionMaxLength: number;
    disabled: boolean;
}>();
const emit = defineEmits<{ apply: [option: SeoSuggestionOption] }>();

const title = ref(props.option.title);
const description = ref(props.option.description);
const titleCounter = useCharsCounter(title, props.titleMaxLength);
const descriptionCounter = useCharsCounter(description, props.descriptionMaxLength);
const id = `seo-suggestion-${props.number}`;
</script>

<template>
  <section
    class="flex flex-col gap-3 rounded-lg border border-input bg-card p-4"
    :aria-labelledby="`${id}-heading`"
  >
    <h3
      :id="`${id}-heading`"
      class="m-0 text-sm font-semibold text-foreground"
    >
      {{ $t('admin.seo_suggestion.option', { number }) }}
    </h3>
    <div class="flex flex-col gap-1">
      <label
        :for="`${id}-title`"
        class="text-xs font-medium text-muted-foreground"
      >{{ $t('admin.seo.title') }}</label>
      <input
        :id="`${id}-title`"
        v-model="title"
        type="text"
        class="form-control"
        autocomplete="off"
      >
      <SeoCharsCounter
        :count="titleCounter.charCount.value"
        :max="titleMaxLength"
        :level="titleCounter.level.value"
        :fill="titleCounter.fill.value"
      />
    </div>
    <div class="flex flex-col gap-1">
      <label
        :for="`${id}-description`"
        class="text-xs font-medium text-muted-foreground"
      >{{ $t('admin.seo.description') }}</label>
      <textarea
        :id="`${id}-description`"
        v-model="description"
        rows="3"
        class="form-control"
      />
      <SeoCharsCounter
        :count="descriptionCounter.charCount.value"
        :max="descriptionMaxLength"
        :level="descriptionCounter.level.value"
        :fill="descriptionCounter.fill.value"
      />
    </div>
    <button
      type="button"
      class="btn btn-primary btn-sm self-end"
      :disabled="disabled"
      @click="emit('apply', { title, description })"
    >
      {{ $t('admin.seo_suggestion.apply') }}
    </button>
  </section>
</template>
