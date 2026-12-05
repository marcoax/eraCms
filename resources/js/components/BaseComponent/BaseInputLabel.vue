

<script>
export default {
	name: 'BaseInputLabel'
};
</script>
<script setup>

import BasePopOver from "./BasePopOver.vue";

defineProps({
	label: {
		type: String,
		default: ''
	},
	required: {
		type: [Number,Boolean],
		default: 0
	},
	for: {
		type: [String,Number],
		default: ''
	},
  tips: {
    type: String,
    default: ''
  },

});

</script>

<template>
  <div class="form-label-wrapper flex justify-between">
    <label
      v-if="label"
      class="form-label"
      :for="$props.for"
    >
      {{ label }} <span
        v-if="required"
        class="text-destructive"
      >*</span>

    </label>
    <basePopOver
      v-if="tips"
      :tip-title="tips"
    >
      <i class="fa-solid fa-circle-info fa-xl cursor-help text-primary" />
    </basePopOver>
  </div>
</template>
<style scoped>

</style>