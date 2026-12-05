<template>
  <div class="col-xs-12 bg-light p-3 border rounded">
    <select-all-btn
      :all-selected="allSelected"
      @action-for-parent="actionSelect"
    >
      <template #label>
        Select
      </template>
    </select-all-btn>
    <div class="row">
      <check-box-items
        v-for="(item, index) in items"
        :key="index"
        :item="item"
        :field="field"
        @update:active="item.active = $event"
        @reset="select"
      />
    </div>
  </div>
</template>
<script setup lang="ts">
import { onMounted, ref } from 'vue';
import CheckBoxItems from './CheckBoxInputComponent.vue';
import SelectAllBtn from './SelectAllButtonComponent.vue';

type GridItem = { id: number | string; title: string; active?: boolean };

const props = defineProps<{ data: GridItem[]; field: string; value: (number | string)[] }>();

const items = ref<GridItem[]>([]);
const allSelected = ref(false);

onMounted(() => {
    items.value = props.data.map((item) => {
        item.active = props.value.includes(item.id);
        return item;
    });
});

function select(): void {
    allSelected.value = false;
}

function actionSelect(status: boolean): void {
    allSelected.value = status;
    items.value.forEach((item) => {
        item.active = status;
    });
}
</script>
