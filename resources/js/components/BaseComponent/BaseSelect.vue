<script setup>
import UniqueID from '../../features/UniqueID.js';
import SetupFormComponent  from '../../features/SetupFormComponent.js';
import BaseErrorMessage from './BaseErrorMessage.vue';
import BaseExtraMsg from "./BaseExtraMsg.vue";
const  props = defineProps( {
	options: {
		type: Array,
		required: true
	},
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
		default: null
	},
	emptyValue:{
		type: String,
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
  <label
    v-if="label"
    :for="uuid"
  >
    {{ label }}
  </label>
  <select
    v-bind="{
      ...$attrs,
      onChange: updateValue
    }"
    :id="uuid"
    class="form-select"
    :value="modelValue"
    :aria-describedby="error ? `${uuid}-error` : null"
    :aria-invalid="error ? true : false"
    :class="{ error }"
  >
    <option
      v-if="emptyValue"
      selected
      value=""
    >
      {{ emptyValue }}
    </option>
    <option
      v-for="(option,index) in options"
      :key="index + '_' + option.id"
      :value="option.id"
      :selected="option === modelValue"
    >
      {{ option.title }}
    </option>
  </select>
  <BaseExtraMsg
    :label="attributes?.extraMsg"
  />
  <BaseErrorMessage
    v-if="error"
    :id="`${uuid}-error`"
  >
    {{ error }}
  </BaseErrorMessage>
</template>