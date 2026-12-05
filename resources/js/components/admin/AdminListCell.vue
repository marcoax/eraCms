<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { AdminListCell, AdminListData } from '../../admin/admin-list-data';
import AdminListBlade from './AdminListBlade.vue';

const props = withDefaults(defineProps<{ cell: AdminListCell; column: AdminListData['columns'][number]; presentation: AdminListData['presentation']; readonly?: boolean; disabled?: boolean }>(), { readonly: false, disabled: false });
const emit = defineEmits<{ save: [cell: AdminListCell, value: string] }>();
const draft = ref('');
watch(() => props.cell, cell => { draft.value = cell.kind === 'standard' ? String(cell.value ?? '') : ''; }, { immediate: true });
function saveValue(event: Event): void {
    draft.value = (event.target as HTMLInputElement | HTMLSelectElement).value;
    emit('save', props.cell, draft.value);
}
const caption = computed(() => {
    const cell = props.cell;
    if (cell.kind !== 'standard') { return ''; }
    return cell.options.find(option => option.value === cell.value)?.label ?? cell.value;
});
const booleanIconName = computed(() => props.cell.kind === 'standard' && props.cell.value ? 'check' : 'times');
const booleanIconClass = computed(() => {
    const name = booleanIconName.value;
    switch (props.presentation.iconSet) {
    case 'fontello': return `icon-${name}`;
    case 'mi': return 'material-icons';
    case 'mdi': return `mdi mdi-${name}`;
    default: return `fa-solid fa-${name}`;
    }
});
</script>

<template>
  <template v-if="cell.kind === 'standard'">
    <button
      v-if="cell.edit && !readonly && column.type === 'boolean'"
      type="button"
      role="switch"
      class="list-switch"
      :aria-label="column.label"
      :aria-checked="!!cell.value"
      :disabled="disabled"
      @click="emit('save', cell, cell.value ? '0' : '1')"
    />
    <select
      v-else-if="cell.edit && !readonly && column.type === 'relation'"
      class="form-select"
      :aria-label="column.label"
      :value="draft"
      :disabled="disabled"
      @change="saveValue"
    >
      <option
        v-for="option in cell.options"
        :key="option.value"
        :value="option.value"
      >
        {{ option.label }}
      </option>
    </select>
    <input
      v-else-if="cell.edit && !readonly"
      type="text"
      class="form-control"
      autocomplete="off"
      :aria-label="column.label"
      :value="draft"
      :disabled="disabled"
      @input="draft = ($event.target as HTMLInputElement).value"
      @change="saveValue"
    >
    <span
      v-else-if="column.type === 'boolean' && cell.value !== null"
      class="bool-status"
    >
      <span
        :class="cell.value ? 'bool-on' : 'bool-off'"
        role="img"
        :aria-label="$t(cell.value ? 'admin.label.active_on' : 'admin.label.active_off')"
      >
        <i
          v-if="presentation.booleanIcons"
          :class="booleanIconClass"
          aria-hidden="true"
        >{{ presentation.iconSet === 'mi' ? booleanIconName : '' }}</i>
        <template v-if="presentation.booleanLabels">{{ $t(cell.value ? 'admin.label.active_on' : 'admin.label.active_off') }}</template>
      </span>
    </span>
    <div
      v-else-if="column.type === 'color'"
      class="color"
      :style="{ backgroundColor: String(cell.value ?? '') }"
      :title="String(cell.value ?? '')"
    />
    <img
      v-else-if="column.type === 'locale' && cell.url"
      class="flag"
      :src="cell.url"
      :alt="`${cell.value}_flag`"
    >
    <a
      v-else-if="cell.thumbnail && cell.url"
      :href="cell.url"
      target="_blank"
      rel="noopener"
    >
      <img
        class="img-thumb"
        :src="cell.thumbnail"
        :alt="column.label"
      >
    </a>
    <a
      v-else-if="column.type === 'upload' && cell.url"
      :href="cell.url"
      target="_blank"
      rel="noopener"
      download
    >{{ $t('admin.label.download') }}</a>
    <span
      v-else-if="Array.isArray(caption)"
      class="inline-flex flex-wrap gap-2"
    >
      <span
        v-for="(item, index) in caption"
        :key="index"
        class="badge bg-info"
      >{{ item }}</span>
    </span>
    <template v-else>
      {{ caption }}
    </template>
  </template>
  <slot
    v-else
    name="blade"
    :cell="cell"
  >
    <AdminListBlade :html="cell.html" />
  </slot>
</template>
