<script>
// use normal <script> to declare options
export default {
	inheritAttrs: false
};
</script>

<script setup lang="ts">

</script>
<template>
  <div class="overflow-x-auto">
    <table
      class="table "
      :class="$attrs['class']"
    >
      <thead class="bg-gray-900 text-white">
        <slot name="header" />
      </thead>
      <tbody>
        <slot />
      </tbody>
    </table>
  </div>
</template>
