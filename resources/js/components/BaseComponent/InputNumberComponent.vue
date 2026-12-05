<template>
  <div class="flex items-center rounded-sm border border-gray-300 overflow-hidden bg-gray-100">
    <button
      v-if="!hideDecreaseBtn"
      type="button"
      class="px-3 bg-gray-100"
      :aria-label="$t('store.items.decrease')"
      @click="decrease"
      @mousedown="continuosDecrement"
      @mouseup="timeoutClear"
    >
      <span
        class="input-group-text"
        aria-hidden="true"
      >-</span>
    </button>

    <input
      v-model.number="quantity"
      type="number"
      :aria-label="inputLabel"
      :min="min"
      :max="max"
      :step="step"
      autocomplete="off"
      class="flex-1 px-3 py-2 text-sm focus:outline-none form-control-square text-center bg-white"
      :class="{ 'text-danger': isActive }"
      @change="changed"
    >
    <button
      v-if="!hideIncreaseBtn"
      type="button"
      class="px-3 bg-gray-100"
      :aria-label="$t('store.items.increase')"
      @click="increase"
      @mouseup="timeoutClear"
      @mousedown="continousIncrement"
    >
      <span
        class="input-group-text"
        aria-hidden="true"
      >+</span>
    </button>
  </div>
</template>
<script setup>
import useQuantityStepper from '../composable/useQuantityStepper';
import {ref, watch} from 'vue';
const {validateQuantity} = useQuantityStepper();
const emit = defineEmits(['update:modelValue']);

const props = defineProps({
	inputLabel: { type: String, default: undefined },
	max: {
		type: Number,
		default: Infinity,
	},
	min: {
		type: Number,
		default: 1,
	},
	step: {
		type: Number,
		default: 1,
	},
	qty: {
		type: Number,
		default: 1,
	},
	hideDecreaseBtn: {
		type: Boolean,
		default: false,
	},
	hideIncreaseBtn: {
		type: Boolean,
		default: false,
	},
});
const quantity = ref(props.qty);
watch(() => props.qty, value => { quantity.value = value; });
const timer = ref(null);
const isActive = ref(false);
const changed = (event) => {
	quantity.value = event.target.valueAsNumber;
	emitEvent();
};
const continousIncrement =() => {

	timer.value = setTimeout(function() {
		increase();
		continousIncrement();
	}, 200);
};
const continuosDecrement = () => {

	timer.value = setTimeout(function() {
		decrease();
		continuosDecrement();
	}, 200);
};

const decrease = () => {

	if (isNaN(quantity.value)) {
		quantity.value = props.min;
	}
	quantity.value -= props.step;
	if(quantity.value < props.min) quantity.value= props.min;
	emitEvent();
};
const increase = () => {

	if (isNaN(quantity.value)) {
		quantity.value = props.min;
	}
	quantity.value += props.step;
	emitEvent();
};

const emitEvent = () =>{
	quantity.value = validateQuantity({
		min_quantity: props.min,
		max_quantity: props.max,
		quantity_step: props.step,
	}, quantity.value);
	emit('update:modelValue', quantity.value);
	notifyUpdate();
};

const timeoutClear = () => clearTimeout(timer.value);
const notifyUpdate = () =>  isActive.value=!isActive.value;
</script>
