<template>
  <label
    class="chip chip-soft"
    :for="'checkbox-'+ keyName"
  >
    <input
      :id="'checkbox-'+ keyName"
      v-model="checked"
      type="checkbox"
      class="sr-only"
      @change="updateCheckbox"
    >
    <span
      v-if="item.color"
      class="size-3.5 shrink-0 rounded-[4px] border border-input"
      :style="'background-color:'+item.color"
    />
    {{ item.name }}
  </label>
</template>
<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';

const props = defineProps<{
    keyName: string;
    item: { id: number; name: string; color?: string | null };
    value: boolean | string;
    eventEmit: string;
}>();

const checked = ref<boolean | string>(props.value);

watch(
    () => props.value,
    (value) => {
        checked.value = value;
    },
);

onMounted(() => {
    /** mitt delivers only the attribute: emitters pass `false` as a second argument that never arrives. */
    window.emitterHub.on('unset-attribute', (attribute) => {
        if (attribute === 'all' || (attribute as { id: number }).id === props.item.id) {
            checked.value = false;
        }
    });
});

function updateCheckbox(): void {
    window.emitterHub.emit(props.eventEmit, { item: props.item, checked: checked.value });
}
</script>
