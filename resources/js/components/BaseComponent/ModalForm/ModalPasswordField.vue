<script setup>
import { defineAsyncComponent } from 'vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';

const BasePassword = defineAsyncComponent(() =>
  import('../BasePassword.vue')
);

defineProps({
  name: {
    type: String,
    required: true
  },
  element: {
    type: Object,
    required: true
  }
});

const modalStore = useModalViewStore();
</script>
<template>
  <BasePassword
    v-model="modalStore.form.item[name]"
    :label="element.label"
    :class="element.cssClass"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
    :required="modalStore.state.mode === 'create'"
    autocomplete="new-password"
  />
  <BasePassword
    v-if="element?.show_confirm"
    v-model="modalStore.form.item[name + '_confirmation']"
    :label="element.label_confirmation"
    :error="modalStore.form.errors?.[name + '_confirmation']"
    :class="element.cssClass"
    :required="modalStore.state.mode === 'create'"
    autocomplete="new-password"
  />
</template>
