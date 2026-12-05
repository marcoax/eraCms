<script>
export default {
  inheritAttrs: false,
};
</script>
<script setup>
import { ref, computed, useAttrs, watch, onMounted } from 'vue';
import UniqueID from '../../features/UniqueID.js';
import BaseErrorMessage from './BaseErrorMessage.vue';
const props = defineProps({

  clearable: {
    type: Boolean,
    default: true
  },
  required: {
    type: [Number, Boolean],
    default: false
  },
  label: {
    type: String,
    default: ''
  },
  modelValue: {
    type: [String, Number],
    default: ''
  },
  error: {
    type: String,
    default: ''
  },
  attributes: {
    type: Object,
    default: () => ({})
  }
});
const emit = defineEmits(['update:modelValue']);
const attrs = useAttrs();
const inputValue = ref(props.modelValue);
watch(() => props.modelValue, value => { inputValue.value = value; });
const uuid = UniqueID().getID();
const inputId = computed(() => attrs.id ?? uuid);
const input = ref(null);
onMounted(() => {
  if (attrs.autofocus !== undefined && attrs.autofocus !== false) {
    input.value.focus();
  }
});
const type = ref('password');
const viewIcon = computed(() => { return (type.value == 'password') ? 'fa-eye' : 'fa-eye-slash'; });

function updateValue(event) {
  inputValue.value = event.target.value;
  emit('update:modelValue', inputValue.value);
}

function toggleVisibility() {
  inputValue.value = input.value.value;
  type.value = type.value === 'password' ? 'text' : 'password';
}

function clearInput() {
  inputValue.value = '';
  emit('update:modelValue', '');
}
</script>
<template>
  <div
    v-if="label"
    class="form-label-wrapper flex justify-between"
  >
    <label
      class="form-label"
      :for="inputId"
    >
      {{ label }} <span
        v-if="required"
        class="text-destructive"
      >*</span>
    </label>
  </div>
  <div class="input-group">
    <input
      v-bind="{
        onInput: updateValue,
        ...$attrs
      }"
      :id="inputId"
      ref="input"
      class="form-control"
      :value="inputValue"
      :placeholder="$attrs.placeholder ?? label"
      :aria-describedby="error ? `${inputId}-error` : null"
      :aria-invalid="error ? true : false"
      :aria-required="required"
      :class="{ error }"
      :required="required"
      :autocomplete="$attrs.autocomplete ?? 'off'"
      :type="type"
    >
    <span
      v-if="clearable"
      class="input-group-text"
    >
      <i
        class="fas fa-eraser cursor-pointer"
        @click="clearInput"
      />
    </span>
    <button
      type="button"
      class="input-group-text"
      :aria-label="label || $attrs.placeholder"
      :aria-controls="inputId"
      :aria-pressed="type === 'text'"
      @click="toggleVisibility"
    >
      <i
        class="fa-solid"
        :class="viewIcon"
        aria-hidden="true"
      />
    </button>
  </div>
  <div
    v-if="attributes?.extraMsg"
    class="form-text my-2"
  >
    {{ attributes?.extraMsg }}
  </div>
  <BaseErrorMessage
    v-if="error"
    :id="`${inputId}-error`"
  >
    {{ error }}
  </BaseErrorMessage>
  <br
    v-if="attributes?.extraMsg && error"
    class="mb-2"
  >
</template>
