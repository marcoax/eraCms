<template>
  <span class="form-check">
    <input
      :id="'checkbox-'+ keyName"
      v-model="checked"
      type="checkbox"
      class="form-check-input"
      :aria-label="$t('product_variants.combination_default') + ': ' + item.combination"
      @change="updateCheckbox"
    >
  </span>
</template>
<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';

type DefaultChange = { item: { id: number }; checked: boolean };

const props = defineProps<{
    keyName: string;
    item: { id: number; combination: string };
    value: boolean | number;
    eventEmit: string;
}>();

const checked = ref(Boolean(props.value));

watch(
    () => props.value,
    (value) => {
        checked.value = Boolean(value);
    },
);

onMounted(() => {
    window.emitterHub.on('unset-default', (event) => {
        const { item, checked: isChecked } = event as DefaultChange;
        if (item.id !== props.item.id) {
            checked.value = Boolean(isChecked);
        }
    });
});

function updateCheckbox(): void {
    window.emitterHub.emit(props.eventEmit, { item: props.item, checked: checked.value });
}
</script>
