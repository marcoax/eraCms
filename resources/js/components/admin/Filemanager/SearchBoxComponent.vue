<script setup>
import BaseInputGroup from '../../BaseComponent/BaseInputGroup.vue';
const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue', 'update-search']);
function update(value) {
    emit('update:modelValue', value);
    emit('update-search', value);
}
</script>

<template>
  <BaseInputGroup
    id="search-text"
    :model-value="props.modelValue"
    type="search"
    prepend="fas fa-search"
    name="searchText"
    :placeholder="$t('admin.file_manager.filter_message')"
    :aria-label="$t('admin.file_manager.filter_message')"
    @update:model-value="update"
  />
</template>
