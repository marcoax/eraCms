<script>
export default {
  inheritAttrs: false
};
</script>
<script setup>
import { computed } from 'vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import { localeLabel } from './localeLabel.js';

/**
 * Renders `field` bound to the modal form value: the base value in the user's locale (or always,
 * when not translatable), the `name_<lang>` value in the other locales. Extra attributes reach every copy.
 */
const props = defineProps({
  name: {
    type: String,
    required: true
  },
  element: {
    type: Object,
    required: true
  },
  field: {
    type: [Object, Function],
    required: true
  }
});

const modalStore = useModalViewStore();

const showsBaseValue = computed(() => modalStore.state.locale === modalStore.state.userLocale || !props.element?.translatable);
const translatedLocale = computed(() => (props.element?.translatable ? modalStore.state.locales.find(lang => lang === modalStore.state.locale) : undefined));
const translatedKey = computed(() => `${props.name}_${translatedLocale.value}`);
</script>
<template>
  <component
    :is="field"
    v-if="showsBaseValue"
    v-model="modalStore.form.item[name]"
    :label="element.label"
    :type="element.type"
    :class="element.cssClass"
    :required="element?.required"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
    v-bind="$attrs"
  />
  <component
    :is="field"
    v-if="translatedLocale"
    :key="translatedKey"
    v-model="modalStore.form.item[translatedKey]"
    :label="localeLabel(element.label, translatedLocale)"
    :type="element.type"
    :class="element.cssClass"
    :error="modalStore.form.errors?.[translatedKey]"
    :attributes="element"
    v-bind="$attrs"
  />
</template>
