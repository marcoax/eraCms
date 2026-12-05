<script>
// use normal <script> to declare options
export default {
	inheritAttrs: false
};
</script>
<script setup>
import {onMounted, nextTick, ref} from 'vue';
import UniqueID from '../../features/UniqueID.js';
import SetupFormComponent from '../../features/SetupFormComponent.js';
import BaseErrorMessage from './BaseErrorMessage.vue';
import BaseExtraMsg from "./BaseExtraMsg.vue";

import flatPickr from 'vue-flatpickr-component';
import 'flatpickr/dist/flatpickr.css';
import BaseInputLabel from "./BaseInputLabel.vue";

const modelDataValue = ref(null);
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
const {updateValue} = SetupFormComponent(props, emit);
const uuid = UniqueID().getID();
const configFlatpickr = {
	wrap: true, // set wrap to true only when using 'input-group'
	dateFormat: 'd-m-Y',
	allowInput: true
};

onMounted(() => {
	nextTick(() => {
		modelDataValue.value=props.modelValue;
	});

});
</script>
<template>
  <div>
    <BaseInputLabel
      :label="label"
      :required="required"
      :for="uuid"
      :tips="attributes?.hint"
    />
    <div class="input-group">
      <flat-pickr
        v-bind="{ onInput: updateValue,...$attrs}"
        :id="uuid"
        v-model="modelDataValue"
        :placeholder="$attrs.placeholder??label"
        :aria-describedby="error ? `${uuid}-error` : null"
        :aria-invalid="error ? true : false"
        :class="{ error }"
        class="form-control"
        :config="configFlatpickr"
      />
      <div class="input-group-text">
        <a
          class="input-button"
          title="clear"
          data-clear
        >
          <i class="fas fa-eraser" />
        </a>
      </div>
    </div>
    <BaseExtraMsg :label="attributes?.extraMsg" />
    <BaseErrorMessage
      v-if="error"
      :id="`${uuid}-error`"
    >
      {{ error }}
    </BaseErrorMessage>
  </div>
</template>
