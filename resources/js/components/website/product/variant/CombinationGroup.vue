<script setup lang="ts">

defineProps( {
	item: {
		type: Object,
		required:false,
		default: null
	},
	attribute: {
		type: String,
		required:false,
		default: ''
	},
});
</script>
<template>
  <span class="eyebrow product-combinations-label">
    {{ item.label }}<template v-if="attribute"> · {{ attribute }}</template>
  </span>
</template>
