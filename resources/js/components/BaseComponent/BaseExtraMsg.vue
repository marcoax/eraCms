<script>
export default {
	name: 'BaseExtraMsg'
};
</script>
<script setup>

defineProps({
	label: {
		type: String,
		default: ''
	},
});
</script>
<template>
  <div
    v-if="label"
    class="form-extraMsg"
  >
    {{ label }}
  </div>
</template>
