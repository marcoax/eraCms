
<script>
// use normal <script> to declare options
export default {
	inheritAttrs: false
};
</script>
<script setup>
import UniqueID from '../../features/UniqueID.js';
import SetupFormComponent  from '../../features/SetupFormComponent.js';
import BaseErrorMessage from './BaseErrorMessage.vue';

const props = defineProps({
	label: {
		type: String,
		default: ''
	},
	modelValue: {
		type: [String, Number],
		default: null
	},
	value: {
		type: [String, Number],
		default: null
	},
	error: {
		type: String,
		default: ''
	}
});

const emit = defineEmits(['update:modelValue']);
const { updateValue } = SetupFormComponent(props,emit );
const uuid = UniqueID().getID();
</script>

<template>
  <input
    v-bind="{ ...$attrs, onChange: updateValue }"
    :id="uuid"
    type="radio"
    :checked="modelValue === value"
  >
  <label
    v-if="label"
    :for="uuid"
  >
    {{ label }}
  </label>
  <BaseErrorMessage
    v-if="error"
    :id="`${uuid}-error`"
  >
    {{ error }}
  </BaseErrorMessage>
</template>
