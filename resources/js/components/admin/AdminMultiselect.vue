<script setup lang="ts">
import { ref, watch } from 'vue';
import { adminRequest } from '../../admin/admin-request';
import i18n from '../../admin/i18n/i18n';
import { notifyError } from '../composable/useNotifier';
import { MultiSelect, type MultiSelectOption, type MultiSelectValue } from './ui/multi-select';

type SuggestSource = { url: string; section: string; field: string };

const props = withDefaults(defineProps<{
    id?: string;
    name: string;
    multiple?: boolean;
    disabled?: boolean;
    options?: MultiSelectOption[];
    initialValue?: string | string[] | null;
    placeholder?: string;
    suggest?: SuggestSource | null;
    /** Attributes of the search input, such as the `aria-*` of the select it replaces. */
    attrs?: Record<string, string>;
}>(), {
    id: undefined,
    multiple: false,
    disabled: false,
    options: () => [],
    initialValue: null,
    placeholder: '',
    suggest: null,
    attrs: () => ({}),
});

const value = ref<MultiSelectValue | MultiSelectValue[] | null>(props.initialValue);
const singleInput = ref<HTMLInputElement | null>(null);

/** Notify read-only form observers after Vue updates the submitted single-relation value. */
watch(value, () => singleInput.value?.dispatchEvent(new Event('change', { bubbles: true })), { flush: 'post' });

/**
 * Asks the admin suggest endpoint for the records matching the term: `q`, `section`, `field` → `id`, `value`.
 * Failed searches report one error without changing the selection; only a valid empty array means no matches.
 */
async function suggestions(query: string): Promise<MultiSelectOption[]> {
    if (!props.suggest) {
        return [];
    }
    const result = await adminRequest<{ id: number | string; value: string }[]>({
        url: props.suggest.url,
        data: { q: query, section: props.suggest.section, field: props.suggest.field },
        responseFormat: 'json',
    });
    if (!result.ok) {
        return [];
    }
    if (!Array.isArray(result.data) || result.data.some(item => !item
        || (typeof item.id !== 'number' && typeof item.id !== 'string') || typeof item.value !== 'string')) {
        notifyError(i18n.global.t('admin.message.request_failed'));
        return [];
    }
    return result.data.map((item) => ({ value: String(item.id), label: item.value }));
}
</script>

<template>
  <MultiSelect
    :id="id"
    v-model="value"
    :multiple="multiple"
    :disabled="disabled"
    :options="options"
    :placeholder="placeholder"
    :input-attrs="attrs"
    :search="suggest ? suggestions : null"
  />
  <template v-if="multiple && Array.isArray(value)">
    <input
      v-for="item in value"
      :key="item"
      type="hidden"
      :name="`${name}[]`"
      :value="item"
    >
  </template>
  <input
    v-else-if="!multiple"
    ref="singleInput"
    type="hidden"
    :name="name"
    :value="value ?? ''"
  >
</template>
