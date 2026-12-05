<script setup lang="ts">
import type { AdminListCapability, AdminListCell as ListCell, AdminListData } from '../../admin/admin-list-data';
import AdminListCell from './AdminListCell.vue';
import AdminListRowActions from './AdminListRowActions.vue';
const props = defineProps<{ row: AdminListData['rows'][number]; columns: AdminListData['columns']; presentation: AdminListData['presentation']; selectable: boolean; selected: boolean; disabled: boolean }>();
const emit = defineEmits<{ save: [id: string, cell: ListCell, value: string]; select: [id: string]; action: [id: string, action: AdminListCapability] }>();
function mobileCells(row: AdminListData['rows'][number], role: string): AdminListData['columns'] {
    return props.columns.filter(column => column.mobile === role && row.cells.some(cell => cell.column === column.key));
}
</script>

<template>
  <tr v-if="row.opensGroup">
    <td
      :colspan="columns.length + Number(selectable) + Number(row.actions.length > 0)"
      class="table-row-group"
    >
      {{ row.group }}
    </td>
  </tr>
  <tr
    :id="`row_${row.id}`"
    :data-group-by-separator="row.group"
  >
    <td
      v-if="selectable"
      class="selectable-column"
    >
      <div class="form-check">
        <input
          :id="`vue-list-select-${row.id}`"
          type="checkbox"
          class="form-check-input"
          autocomplete="off"
          :value="row.id"
          :checked="selected"
          :disabled="disabled"
          @change="emit('select', row.id)"
        >
        <label
          class="form-check-label text-start"
          :for="`vue-list-select-${row.id}`"
        ><span class="sr-only">{{ $t('admin.list.select_record', { record: row.label }) }}</span></label>
      </div>
    </td>
    <td class="list-mobile-summary">
      <div
        v-for="column in mobileCells(row, 'media').slice(0, 1)"
        :key="column.key"
        class="list-mobile-media"
      >
        <AdminListCell
          :cell="row.cells.find(cell => cell.column === column.key)!"
          :column="column"
          :presentation="presentation"
          readonly
        />
      </div>
      <div class="min-w-0 flex-1">
        <div
          v-for="column in mobileCells(row, 'title').slice(0, 1)"
          :key="column.key"
          class="truncate font-medium"
        >
          <AdminListCell
            :cell="row.cells.find(cell => cell.column === column.key)!"
            :column="column"
            :presentation="presentation"
            readonly
          />
        </div>
        <div class="truncate font-mono text-[12px] text-muted-foreground">
          <template
            v-for="(column, index) in mobileCells(row, 'meta')"
            :key="column.key"
          >
            {{ index ? ' · ' : '' }}{{ column.key === 'id' ? '#' : '' }}<AdminListCell
              :cell="row.cells.find(cell => cell.column === column.key)!"
              :column="column"
              :presentation="presentation"
              readonly
            />
          </template>
        </div>
      </div>
    </td>
    <td
      v-for="column in columns"
      :key="column.key"
      :class="[column.class, { 'md:text-center': column.type === 'boolean' }]"
      :data-list-column="column.key"
      :data-list-mobile="column.mobile"
      :data-list-label="column.label"
    >
      <AdminListCell
        v-if="row.cells.find(cell => cell.column === column.key)"
        :cell="row.cells.find(cell => cell.column === column.key)!"
        :column="column"
        :presentation="presentation"
        :disabled="disabled"
        @save="(cell, value) => emit('save', row.id, cell, value)"
      >
        <template #blade="slotProps">
          <slot
            name="blade"
            v-bind="slotProps"
            :row="row"
          />
        </template>
      </AdminListCell>
    </td>
    <td
      v-if="row.actions.length"
      class="list-actions"
    >
      <AdminListRowActions
        :row="row"
        :presentation="presentation"
        :disabled="disabled"
        @action="action => emit('action', row.id, action)"
      />
    </td>
  </tr>
</template>
