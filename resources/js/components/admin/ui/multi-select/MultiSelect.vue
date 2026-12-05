<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import type { MultiSelectOption, MultiSelectValue } from '.';
import { useDebounceFn } from '@vueuse/core';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import i18n from '../../../../admin/i18n/i18n';
import { cn } from '../../../../admin/lib/utils';
const props = withDefaults(defineProps<{
    id?: string;
    /** With `search`, the options only name the initial selection: the list shows the remote results. */
    options?: MultiSelectOption[];
    multiple?: boolean;
    /** Closes portalled options too: an inert list container cannot block a popup outside it. */
    disabled?: boolean;
    placeholder?: string;
    /** Attributes of the search input, such as the `aria-*` of the field it stands for. */
    inputAttrs?: Record<string, string>;
    /** Remote search: replaces client-side filtering, runs from the first character with a 300 ms debounce. */
    search?: ((term: string) => Promise<MultiSelectOption[]>) | null;
    class?: HTMLAttributes['class'];
}>(), {
    id: undefined,
    options: () => [],
    multiple: false,
    disabled: false,
    placeholder: '',
    inputAttrs: () => ({}),
    search: null,
    class: '',
});
const model = defineModel<MultiSelectValue | MultiSelectValue[] | null>({ default: null });
const { t } = i18n.global;
const open = ref(false);
watch(() => props.disabled, (disabled) => { if (disabled) { open.value = false; } });
const results = ref<MultiSelectOption[]>([]);
const searchedTerm = ref('');
const input = ref<InstanceType<typeof ComboboxInput>>();
/** Labels of every option given or found, so a selected value keeps its label after the remote results change. */
const labels = reactive(new Map<MultiSelectValue, string>());
const shownOptions = computed(() => (props.search ? results.value : props.options));
watch([() => props.options, results], (lists) => lists.flat().forEach((option) => labels.set(option.value, option.label)), { immediate: true });
const selected = computed<MultiSelectValue[]>(() => {
    if (props.multiple) {
        return Array.isArray(model.value) ? model.value : [];
    }
    return model.value === null || model.value === undefined || model.value === '' ? [] : [model.value as MultiSelectValue];
});
function labelOf(value: MultiSelectValue): string {
    return labels.get(value) ?? String(value);
}
function remove(value: MultiSelectValue): void {
    model.value = selected.value.filter((item) => item !== value);
}
function removeLast(event: KeyboardEvent): void {
    if (props.multiple && (event.target as HTMLInputElement).value === '' && selected.value.length) {
        remove(selected.value[selected.value.length - 1]);
    }
}
const searchRemote = useDebounceFn(async (term: string) => {
    const found = term && props.search ? await props.search(term) : [];
    if (term === searchedTerm.value) {
        results.value = found;
    }
}, 300);

/** In single mode the input shows the selected label: selecting it on open lets typing replace it. */
async function onOpenChange(isOpen: boolean): Promise<void> {
    if (isOpen && !props.multiple) {
        await nextTick();
        (input.value?.$el as HTMLInputElement | undefined)?.select();
    }
}

function onInput(event: Event): void {
    if (props.search) {
        searchedTerm.value = (event.target as HTMLInputElement).value.trim();
        searchRemote(searchedTerm.value);
    }
}
</script>

<template>
  <ComboboxRoot
    v-model="model"
    v-model:open="open"
    :disabled="disabled"
    :multiple="multiple"
    :ignore-filter="!!search"
    open-on-click
    @update:open="onOpenChange"
  >
    <ComboboxAnchor
      data-slot="multiselect"
      :class="cn('form-control flex flex-wrap items-center gap-1 py-1 focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/25 has-[[aria-invalid=true]]:border-destructive', props.class)"
    >
      <template v-if="multiple">
        <span
          v-for="value in selected"
          :key="value"
          data-slot="multiselect-tag"
          class="inline-flex max-w-full items-center gap-1 rounded-sm bg-accent py-0.5 pr-1 pl-2 text-sm font-semibold text-accent-foreground"
        >
          <span class="truncate">{{ labelOf(value) }}</span>
          <button
            type="button"
            data-remove
            :disabled="disabled"
            class="inline-flex size-5 shrink-0 items-center justify-center rounded-sm opacity-75 hover:opacity-100 max-lg:size-7"
            :aria-label="`${t('admin.label.remove')} ${labelOf(value)}`"
            @click="remove(value)"
          >
            <i
              class="fas fa-times text-xs"
              aria-hidden="true"
            />
          </button>
        </span>
      </template>
      <ComboboxInput
        :id="id"
        ref="input"
        v-bind="inputAttrs"
        :placeholder="selected.length ? '' : placeholder"
        :display-value="multiple ? undefined : () => (selected.length ? labelOf(selected[0]) : '')"
        class="min-w-16 flex-1 bg-transparent py-0.5 outline-none placeholder:text-muted-foreground"
        @input="onInput"
        @keydown.backspace="removeLast"
      />
      <button
        v-if="!multiple && selected.length"
        type="button"
        data-clear
        :disabled="disabled"
        class="inline-flex size-6 shrink-0 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground max-lg:size-8"
        :aria-label="t('admin.label.clear')"
        @click="model = null"
      >
        <i
          class="fas fa-times text-xs"
          aria-hidden="true"
        />
      </button>
      <ComboboxTrigger
        tabindex="-1"
        class="inline-flex size-6 shrink-0 items-center justify-center text-muted-foreground max-lg:size-8"
      >
        <i
          class="fas fa-chevron-down text-xs"
          aria-hidden="true"
        />
      </ComboboxTrigger>
    </ComboboxAnchor>
    <ComboboxPortal>
      <ComboboxContent
        data-slot="multiselect-content"
        position="popper"
        :side-offset="4"
        class="z-[20005] w-[var(--reka-combobox-trigger-width)] max-w-[calc(100vw-1rem)] rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md"
      >
        <ComboboxViewport class="max-h-[min(18rem,var(--reka-combobox-content-available-height))] overflow-y-auto">
          <ComboboxEmpty
            v-if="!search || searchedTerm"
            class="px-2 py-1.5 text-sm text-muted-foreground"
          >
            {{ t('admin.label.no_results') }}
          </ComboboxEmpty>
          <ComboboxItem
            v-for="option in shownOptions"
            :key="option.value"
            :value="option.value"
            :text-value="option.label"
            data-slot="multiselect-option"
            class="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-none data-[highlighted]:bg-secondary data-[highlighted]:text-secondary-foreground data-[state=checked]:bg-accent data-[state=checked]:font-semibold data-[state=checked]:text-accent-foreground max-lg:py-2.5"
          >
            <span class="flex-1">{{ option.label }}</span>
            <ComboboxItemIndicator>
              <i
                class="fas fa-check text-xs"
                aria-hidden="true"
              />
            </ComboboxItemIndicator>
          </ComboboxItem>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>
