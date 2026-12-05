<script setup lang="ts">
import { ref, toRef, watch } from 'vue';
import { Sheet, SheetContent, SheetTitle } from './ui/sheet';
import SeoSuggestionOption from './SeoSuggestionOption.vue';
import SeoSuggestionSettings from './SeoSuggestionSettings.vue';
import { useSeoSuggestion, type SeoSuggestionOption as Option, type SeoSuggestionPanelProps } from './composable/useSeoSuggestion';
/** Locale-specific suggestions and saved section progress, opened from the SEO card header; applying only fills the form. */
const props = defineProps<{
    /** The locale selected in the SEO section. */
    locale: string;
    panel: SeoSuggestionPanelProps;
}>();
const root = ref<HTMLElement | null>(null);
const open = ref(false);
const generation = ref(0);
const settings = ref(props.panel.guidelines);
const settingsBusy = ref(false);
const { progress, progressPending, progressMessage, refreshProgress, tone, pending, message, shown, current, isApplicable, refresh, generate, apply, invalidateSuggestions } = useSeoSuggestion(props.panel, toRef(props, 'locale'), root);

watch(open, (isOpen) => {
    if (isOpen) {
        tone.value = settings.value.defaultTone;
        refresh();
        void refreshProgress();
    }
});
watch(() => props.locale, () => {
    if (open.value) {
        void refreshProgress();
    }
});
async function request(): Promise<void> {
    await generate();
    generation.value++;
}

function applyOption(option: Option): void {
    if (apply(option)) {
        open.value = false;
    }
}
</script>

<template>
  <div
    ref="root"
    class="flex"
  >
    <button
      type="button"
      class="btn btn-primary min-h-[44px] w-full font-semibold sm:w-auto"
      aria-haspopup="dialog"
      @click="open = true"
    >
      <i
        class="fas fa-magic"
        aria-hidden="true"
      />
      {{ $t('admin.seo_suggestion.open') }}
    </button>
    <Sheet v-model:open="open">
      <SheetContent
        side="right"
        class="w-full max-w-none gap-4 overflow-y-auto p-5 sm:w-[440px] sm:max-w-[calc(100vw-2rem)]"
        aria-describedby="seo-suggestion-intro"
      >
        <div class="flex items-start justify-between gap-3">
          <SheetTitle class="m-0 text-base font-semibold text-foreground">
            {{ $t('admin.seo_suggestion.title') }}
            <span class="font-mono text-xs uppercase text-muted-foreground">{{ locale }}</span>
          </SheetTitle>
          <button
            type="button"
            class="btn btn-outline"
            :aria-label="$t('admin.seo_suggestion.close')"
            @click="open = false"
          >
            <i
              class="fas fa-times"
              aria-hidden="true"
            />
          </button>
        </div>
        <p
          id="seo-suggestion-intro"
          class="m-0 text-sm text-muted-foreground"
        >
          {{ $t('admin.seo_suggestion.intro') }}
        </p>
        <div class="flex flex-col gap-2">
          <p
            v-if="progress"
            class="m-0 text-sm font-bold text-muted-foreground"
            role="status"
          >
            {{ $t('admin.seo_suggestion.progress', { complete: progress.complete, total: progress.total }) }}
          </p>
          <a
            v-if="progress?.nextUrl"
            class="btn btn-outline"
            :href="progress.nextUrl"
          >{{ $t('admin.seo_suggestion.next_to_fix') }}</a>
          <button
            v-else
            type="button"
            class="btn btn-outline"
            disabled
          >
            {{ $t('admin.seo_suggestion.next_to_fix') }}
          </button>
          <p
            v-if="progressPending || (progress && !progress.nextUrl)"
            class="m-0 text-sm text-muted-foreground"
            role="status"
          >
            {{ $t(progressPending ? 'admin.seo_suggestion.progress_loading' : 'admin.seo_suggestion.no_next_to_fix') }}
          </p>
          <p
            v-if="progressMessage"
            class="alert alert-danger m-0"
            role="alert"
          >
            {{ progressMessage }}
          </p>
        </div>
        <SeoSuggestionSettings
          v-model="tone"
          :section="panel.section"
          :settings="settings"
          :disabled="pending"
          @busy="settingsBusy = $event"
          @changed="settings = $event; invalidateSuggestions()"
        />
        <dl class="m-0 flex flex-col gap-1 rounded-lg border border-input p-3 text-sm">
          <dt class="text-xs font-medium text-muted-foreground">
            {{ $t('admin.seo_suggestion.current') }}
          </dt>
          <dd class="m-0 font-medium text-foreground">
            {{ current.title || $t('admin.seo_suggestion.empty_value') }}
          </dd>
          <dd class="m-0 text-muted-foreground">
            {{ current.description || $t('admin.seo_suggestion.empty_value') }}
          </dd>
        </dl>
        <button
          type="button"
          class="btn btn-primary"
          :disabled="pending || settingsBusy"
          :aria-busy="pending"
          @click="request"
        >
          {{ $t(pending ? 'admin.seo_suggestion.generating' : (shown ? 'admin.seo_suggestion.regenerate' : 'admin.seo_suggestion.generate')) }}
        </button>
        <p
          v-if="message"
          class="alert alert-danger m-0"
          role="alert"
        >
          {{ message }}
        </p>
        <p
          v-if="shown?.verdict === 'insufficient'"
          class="alert alert-warning m-0"
          role="status"
        >
          {{ shown.reason }}
        </p>
        <p
          v-else-if="shown && !isApplicable"
          class="alert alert-warning m-0"
          role="status"
        >
          {{ $t('admin.seo_suggestion.obsolete') }}
        </p>
        <template v-if="shown?.verdict === 'ok'">
          <SeoSuggestionOption
            v-for="(option, index) in shown.options"
            :key="`${generation}-${index}`"
            :option="option"
            :number="index + 1"
            :title-max-length="panel.titleMaxLength"
            :description-max-length="panel.descriptionMaxLength"
            :disabled="pending || settingsBusy || !isApplicable"
            @apply="applyOption"
          />
        </template>
      </SheetContent>
    </Sheet>
  </div>
</template>
