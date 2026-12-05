<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { adminRequest } from '../../admin/admin-request';
import { adminServerPath } from '../../admin/admin-globals';
import i18n from '../../admin/i18n/i18n';
import type { SeoGuidelinesSettings } from './composable/useSeoSuggestion';

const props = defineProps<{
    section: string;
    settings: SeoGuidelinesSettings;
    disabled: boolean;
}>();
const emit = defineEmits<{
    changed: [settings: SeoGuidelinesSettings];
    busy: [value: boolean];
}>();
const tone = defineModel<string>({ required: true });
const id = useId();
const editing = ref(false);
const draft = ref(props.settings.markdown);
const pending = ref(false);
const error = ref('');
const saved = ref(false);
const tooLarge = computed(() => new TextEncoder().encode(draft.value).length > props.settings.maxBytes);

async function save(method: 'PUT' | 'DELETE' | 'PATCH'): Promise<void> {
    if (pending.value || props.disabled) {
        return;
    }
    pending.value = true;
    emit('busy', true);
    error.value = '';
    saved.value = false;
    const result = await adminRequest<SeoGuidelinesSettings>({
        url: `${adminServerPath()}/api/services/seo-guidelines${method === 'PATCH' ? '/tone' : ''}`,
        method,
        data: { section: props.section, ...(method === 'PATCH' ? { tone: tone.value } : { guidelines: draft.value }) },
        notifyError: false,
    });
    pending.value = false;
    emit('busy', false);
    if (!result.ok || !result.data) {
        error.value = result.message || i18n.global.t('admin.message.request_failed');
        return;
    }
    draft.value = result.data.markdown;
    tone.value = result.data.defaultTone;
    saved.value = true;
    emit('changed', result.data);
}
</script>

<template>
  <div class="flex flex-col gap-3">
    <label :for="`${id}-tone`">{{ $t('admin.seo_suggestion.tone') }}</label>
    <select
      :id="`${id}-tone`"
      v-model="tone"
      class="form-select"
      :disabled="disabled || pending"
    >
      <option
        v-for="(label, value) in settings.tones"
        :key="value"
        :value="value"
      >
        {{ $t(label) }}
      </option>
    </select>
    <div class="flex flex-wrap gap-2">
      <button
        v-if="settings.canEdit"
        type="button"
        class="btn btn-outline"
        :disabled="disabled || pending"
        @click="save('PATCH')"
      >
        {{ $t('admin.seo_suggestion.save_default_tone') }}
      </button>
      <button
        type="button"
        class="btn btn-outline"
        :aria-expanded="editing"
        :aria-controls="`${id}-editor`"
        @click="editing = !editing"
      >
        {{ $t('admin.seo_suggestion.view_guidelines') }}
      </button>
    </div>
    <p
      v-if="settings.unfilled"
      class="alert alert-warning m-0"
      role="status"
    >
      {{ $t('admin.seo_suggestion.guidelines_unfilled') }}
      <button
        type="button"
        class="underline"
        :aria-controls="`${id}-editor`"
        @click="editing = true"
      >
        {{ $t('admin.seo_suggestion.view_guidelines') }}
      </button>
    </p>
    <div
      v-if="editing"
      :id="`${id}-editor`"
      class="flex flex-col gap-3"
    >
      <label :for="`${id}-markdown`">{{ $t('admin.seo_suggestion.guidelines') }}</label>
      <textarea
        :id="`${id}-markdown`"
        v-model="draft"
        class="form-control"
        rows="12"
        :readonly="!settings.canEdit"
        :disabled="disabled || pending"
        :aria-invalid="tooLarge"
        :aria-describedby="`${id}-limit`"
      />
      <p
        :id="`${id}-limit`"
        class="m-0 text-sm text-muted-foreground"
      >
        {{ $t('admin.seo_suggestion.guidelines_limit', { max: settings.maxBytes }) }}
      </p>
      <div
        v-if="settings.canEdit"
        class="flex flex-wrap gap-2"
      >
        <button
          type="button"
          class="btn btn-primary"
          :disabled="disabled || pending || tooLarge"
          @click="save('PUT')"
        >
          {{ $t('admin.seo_suggestion.save_guidelines') }}
        </button>
        <button
          type="button"
          class="btn btn-outline"
          :disabled="disabled || pending"
          @click="save('DELETE')"
        >
          {{ $t('admin.seo_suggestion.reset_guidelines') }}
        </button>
      </div>
    </div>
    <p
      v-if="error"
      class="alert alert-danger m-0"
      role="alert"
    >
      {{ error }}
    </p>
    <p
      v-if="saved"
      class="alert alert-info m-0"
      role="status"
    >
      {{ $t('admin.seo_suggestion.settings_saved') }}
    </p>
  </div>
</template>
