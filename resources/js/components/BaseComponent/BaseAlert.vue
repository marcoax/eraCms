<template>
  <div class="alert">
    <slot name="content" />
  </div>
</template>

<script setup>

defineProps({
	alertClass: {
		type: String,
		default: ''
	}
});

</script>