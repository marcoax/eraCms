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
import BaseExtraMsg from "./BaseExtraMsg.vue";
import BaseInputLabel from "./BaseInputLabel.vue";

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
		type: [String, Number],
		default: ''
	},
  attributes:{
   type: Object,
    default: () => ({})
  },
  required: {
    type: [Number,Boolean],
    default: 0
  },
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
    <textarea
      v-bind="{ onInput: updateValue,
                ...$attrs}"
      :id="uuid"
      class="form-control"
      :value="modelValue"
      :placeholder="$attrs.placeholder??label"
      :aria-describedby="error ? `${uuid}-error` : null"
      :aria-invalid="error ? true : false"
      :class="{ error }"
    />
    <BaseExtraMsg :label="attributes?.extraMsg" />
    <BaseErrorMessage
      v-if="error"
      :id="`${uuid}-error`"
    >
      {{ error }}
    </BaseErrorMessage>
  </div>
</template>
