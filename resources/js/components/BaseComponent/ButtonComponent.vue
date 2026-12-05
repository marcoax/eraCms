<script setup>

 
defineProps({
	label: {
		type: String,
		required: false,
		default: '',
	},
	iconStyle: {
		type: String,
		default: 'fa-solid fa-lg fa-rotate-right',
		required: false,
	},
	url: {
		type: String,
		default: '#',
		required: false,
	},
});
</script>

<template>
  <a
    :href="url"
  >
    {{ label }}
    <i :class="iconStyle" />
  </a>
</template>
