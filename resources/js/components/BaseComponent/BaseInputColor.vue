<script lang="ts">
export default {
	inheritAttrs: false
};
</script>
<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import UniqueID from '../../features/UniqueID.js';
import BaseErrorMessage from './BaseErrorMessage.vue';

const props = withDefaults(defineProps<{
	modelValue?: string | null;
	name?: string;
	id?: string;
	label?: string;
	error?: string;
	clearable?: boolean;
}>(), {
	modelValue: '',
	name: undefined,
	id: undefined,
	label: '',
	error: '',
	clearable: true,
});

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const uuid = props.id ?? `color-${UniqueID().getID()}`;

/** The value the field submits: only ever an empty string, a hex color or the untouched initial value. */
const value = ref(props.modelValue ?? '');
/** What the text input shows, which may be a hex color still being typed. */
const text = ref(value.value);

watch(() => props.modelValue ?? '', (modelValue) => {
	if (modelValue !== value.value) {
		value.value = modelValue;
		text.value = value.value;
	}
});

function isHexColor(color: string): boolean {
	return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(color);
}

const isTextInvalid = computed(() => text.value.trim() !== '' && !isHexColor(text.value.trim()));

const hexColor = computed(() => (isHexColor(value.value) ? value.value : ''));

/** `<input type="color">` only takes `#rrggbb` and cannot be empty, so it falls back to black. */
const nativeValue = computed(() => {
	if (hexColor.value === '') {
		return '#000000';
	}
	const digits = hexColor.value.slice(1).toLowerCase();
	return digits.length === 3 ? `#${digits.replace(/./g, '$&$&')}` : `#${digits}`;
});

function commit(color: string): void {
	value.value = color;
	emit('update:modelValue', color);
}

function onTextInput(event: Event): void {
	text.value = (event.target as HTMLInputElement).value;
	const color = text.value.trim();
	if (color === '' || isHexColor(color)) {
		commit(color);
	}
}

function onTextChange(): void {
	if (isTextInvalid.value) {
		text.value = value.value;
	}
}

function clearInput(): void {
	text.value = '';
	commit('');
}

function onNativeInput(event: Event): void {
	const color = (event.target as HTMLInputElement).value;
	text.value = color;
	commit(color);
}
</script>

<template>
  <div>
    <label
      v-if="label"
      class="form-label"
      :for="uuid"
    >
      {{ label }}
    </label>

    <div class="input-group">
      <input
        v-bind="$attrs"
        :id="uuid"
        type="text"
        class="form-control"
        :value="text"
        :placeholder="($attrs.placeholder as string | undefined) ?? label"
        :aria-describedby="error ? `${uuid}-error` : undefined"
        :aria-invalid="error || isTextInvalid ? true : undefined"
        :class="{ error, 'is-invalid': isTextInvalid }"
        @input="onTextInput"
        @change="onTextChange"
      >
      <span
        class="input-group-text color-field-preview w-[44px]"
        :style="{ backgroundColor: hexColor }"
      />
      <input
        type="color"
        class="color-field-native h-auto w-[45px] border border-input p-1"
        :value="nativeValue"
        :aria-label="label || 'Color'"
        @input="onNativeInput"
      >
      <button
        v-if="clearable"
        type="button"
        class="input-group-text"
        title="Clear"
        aria-label="Clear"
        @click="clearInput"
      >
        <i
          class="fas fa-eraser"
          aria-hidden="true"
        />
      </button>
      <input
        v-if="name"
        type="hidden"
        :name="name"
        :value="value"
      >
    </div>
    <BaseErrorMessage
      v-if="error"
      :id="`${uuid}-error`"
    >
      {{ error }}
    </BaseErrorMessage>
  </div>
</template>
