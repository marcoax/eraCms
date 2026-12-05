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
import BaseInputLabel from './BaseInputLabel.vue';
import BaseExtraMsg from "./BaseExtraMsg.vue";

const props = defineProps({
	label: {
		type: String,
		default: ''
	},
	required: {
		type: [Number,Boolean],
		default: 0
	},
	error: {
		type: String,
		default: ''
	},
	modelValue: {
		type: [String, Number],
		default: ''
	},
  attributes:{
    type: Object,
    default: () => ({})
  }
});

const emit = defineEmits(['update:modelValue']);
const { updateValue } = SetupFormComponent(props,emit );
const uuid = UniqueID().getID();
</script>
<template>
  <div class="col-auto">
    <BaseInputLabel
      :label="label"
      :required="required"
      :for="uuid"
      :tips="attributes?.hint"
    />

    <input
      v-bind="{ onInput: updateValue,
                ...$attrs}"
      :id="uuid"
      class="form-control"
      :value="modelValue"
      :placeholder="$attrs.placeholder??label"
      :aria-describedby="error ? `${uuid}-error` : null"
      :aria-invalid="!!error"
      :class="{ error }"
      autocomplete="off"
      :max="attributes.numberStepper?.max"
      :min="attributes.numberStepper?.mix"
      :step="attributes.numberStepper?.step"
    >
    <BaseExtraMsg
      :label="attributes?.extraMsg"
    />

    <BaseErrorMessage
      v-if="error"
      :id="`${uuid}-error`"
    >
      {{ error }}
    </BaseErrorMessage>
  </div>
</template>
