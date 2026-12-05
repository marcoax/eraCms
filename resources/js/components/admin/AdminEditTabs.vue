<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Tabs } from './ui/tabs';

const element = ref<HTMLDivElement | null>(null);
const activeTab = ref('content_tab');

onMounted(() => {
    const requestedTab = window.location.hash.slice(1);
    const trigger = Array.from(element.value?.querySelectorAll('[role="tab"]') ?? [])
        .find((candidate) => candidate.getAttribute('data-tab-value') === requestedTab && !candidate.hasAttribute('disabled'));
    if (trigger) {
        activeTab.value = requestedTab;
    }
});

function selectTab(value: string | number): void {
    activeTab.value = String(value);
    window.history.replaceState(window.history.state, '', `#${activeTab.value}`);
}
</script>

<template>
  <div ref="element">
    <Tabs
      variant="underline"
      class="gap-5"
      :model-value="activeTab"
      @update:model-value="selectTab"
    >
      <slot />
    </Tabs>
  </div>
</template>
