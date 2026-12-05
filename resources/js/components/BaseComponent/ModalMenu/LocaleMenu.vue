<script setup>
import { computed } from 'vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import LocaleTabs from '../../admin/LocaleTabs.vue';

const modalStore = useModalViewStore();

const showBar = computed(() => Object.values(modalStore.state.config).some(value => value?.translatable === true));
// The user's locale first, as the default locale leads the selector of the edit page.
const locales = computed(() => Object.fromEntries(
  [modalStore.state.userLocale, ...modalStore.state.availableLocales.filter(lang => lang !== modalStore.state.userLocale)]
    .map(lang => [lang, lang.toUpperCase()])
));
</script>
<template>
  <LocaleTabs
    v-if="showBar"
    :model-value="modalStore.state.locale"
    :locales="locales"
    :label="$t('admin.label.locale')"
    @update:model-value="modalStore.setLocale"
  />
</template>
