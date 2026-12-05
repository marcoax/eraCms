<script setup>
import { computed } from 'vue';
import { Tabs, TabsList, TabsTrigger } from '../../admin/ui/tabs';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';

const modalStore = useModalViewStore();

// Content alone needs no tabs: they appear with the SEO tab or a configured tab to show.
const hasTabs = computed(() => !!modalStore.state.modalConfig?.showSeo || modalStore.configuredTabs.length > 0);
</script>
<template>
  <!-- Same underline tabs as the edit page; the panels are the fields BaseForm filters by tab. -->
  <Tabs
    v-if="hasTabs"
    v-model="modalStore.state.tab"
    variant="underline"
  >
    <TabsList id="editTab">
      <TabsTrigger value="content">
        <i
          class="fa-solid fa-file-alt"
          aria-hidden="true"
        />
        {{ $t('admin.label.content') }}
      </TabsTrigger>
      <TabsTrigger
        v-for="tab in modalStore.configuredTabs"
        :key="tab.context"
        :value="tab.context"
      >
        <i
          :class="`fa-solid fa-${tab.icon}`"
          aria-hidden="true"
        />
        {{ tab.title }}
      </TabsTrigger>
      <TabsTrigger
        v-if="modalStore.state.modalConfig?.showSeo"
        value="seo"
      >
        <i
          class="fa-solid fa-globe-africa"
          aria-hidden="true"
        />
        {{ $t('admin.label.seo') }}
      </TabsTrigger>
    </TabsList>
  </Tabs>
</template>
