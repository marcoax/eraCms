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
	error: {
		type: String,
		default: ''
	},
	modelValue: {
		type: [Boolean,Number],
		default: false
	},
});

const emit = defineEmits(['update:modelValue']);
const { updateValue } = SetupFormComponent(props,emit );
const uuid = UniqueID().getID();
</script>

<template>
  <div class="form-check">
    <input
      v-bind="{ ...$attrs, onChange: updateValue }"
      :id="uuid"
      :checked="modelValue"
      type="checkbox"
      class="form-check-input"
    >
    <label
      v-if="label"
      class="form-check-label"
      :for="uuid"
    >
      {{ label }}
    </label>
  </div>
  <BaseErrorMessage
    v-if="error"
    :id="`${uuid}-error`"
  >
    {{ error }}
  </BaseErrorMessage>
</template>

