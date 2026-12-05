<template>
  <label class="block col-xs-12 col-sm-6 col-lg-4">
    <input
      :checked="item.active"
      :value="item.id"
      :name=" field + '[]'"
      type="checkbox"
      @change="$emit('update:active', ($event.target as HTMLInputElement).checked)"
      @click="$emit('reset')"
    >
    {{ item.title }}
  </label>
</template>
<script setup lang="ts">
defineProps<{ item: { id: number | string; title: string; active?: boolean }; field: string }>();
defineEmits<{ 'update:active': [checked: boolean]; reset: [] }>();
</script>
