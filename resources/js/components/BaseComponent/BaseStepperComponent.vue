
<script lang="ts">
export default {
	name: 'BaseStepperComponent'
};
</script>

<script setup lang="ts">
import {computed} from 'vue';
import stepperModes from '../types/stepperMode';

interface Props {
  quantity: number;
}

const props = withDefaults(defineProps<Props>(), {
	quantity: 0,
});

// type-based
const emit = defineEmits<{
  (e: '@update', mode: string): void
}>();

const isQuantityDisabled = computed<boolean>(() => {
	return (props.quantity) ? false : true;
});

const updateQuantity = (mode: stepperModes) => {
	emit('@update', mode);
};
</script>

<template>
  <div
    class="product-page-add-input"
  >
    <div class="cart_stepper">
      <button
        class="btn cart_stepper_btn"
        :class="{'disabled':isQuantityDisabled }"
        :disabled="isQuantityDisabled"
        @click="updateQuantity(stepperModes.decrement)"
      >
        <i class="fa-solid fa-minus" />
      </button>
      <div class="cart_stepper_basket">
        <i
          class="cart_stepper_basket_icon fa-solid fa-cart-plus fa-fw text-danger pointer"
          @click="updateQuantity(stepperModes.increment)"
        />
        <br><span
          v-if="!isQuantityDisabled"
          class="badge rounded-pill bg-success"
        > {{ props.quantity }}</span>
      </div>
      <button
        class="btn cart_stepper_btn"
        @click="updateQuantity(stepperModes.increment)"
      >
        <i class="fa-solid fa-plus" />
      </button>
    </div>
  </div>
</template>
