<script setup>
import { defineAsyncComponent } from 'vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import BaseErrorMessage from '../BaseErrorMessage.vue';
import BaseInputLabel from '../BaseInputLabel.vue';
import { MultiSelect } from '../../admin/ui/multi-select';

const BaseSelect = defineAsyncComponent(() =>
  import('../BaseSelect.vue')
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
  <BaseInputLabel
    :label="element.label"
    :required="element?.required"
    :for="name"
    :tips="element?.hint"
  />
  <template v-if="element?.multiple">
    <MultiSelect
      :id="name"
      v-model="modalStore.form.item[name]"
      multiple
      :options="element?.options"
      :input-attrs="modalStore.form.errors?.[name] ? { 'aria-invalid': 'true', 'aria-describedby': `${name}-error` } : {}"
    />
    <BaseErrorMessage
      v-if="modalStore.form.errors?.[name]"
      :id="`${name}-error`"
    >
      {{ modalStore.form.errors?.[name] }}
    </BaseErrorMessage>
  </template>
  <BaseSelect
    v-else
    v-model="modalStore.form.item[name]"
    :options="element?.options"
    :class="element.cssClass"
    :placeholder="element?.placeholder"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
  />
</template>
