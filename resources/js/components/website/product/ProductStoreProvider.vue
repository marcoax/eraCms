<script setup lang="ts">
// render less component to share the product store data
import { provide } from 'vue';
import store from './support/store';
provide('store', store);
</script>
<template>
  <slot />
</template>
