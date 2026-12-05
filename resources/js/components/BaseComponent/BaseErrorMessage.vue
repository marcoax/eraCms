<script setup>
defineProps({
	id: {
		type: [String, Number],
		required: true
	}
});
</script>

<template>
  <div>
    <div
      :id="id"
      aria-live="assertive"
      class="text-destructive"
    >
      <slot />
    </div>
  </div>
</template>

