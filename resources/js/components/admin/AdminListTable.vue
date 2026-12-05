<script setup lang="ts">
import { computed } from 'vue';
import type { AdminListCapability, AdminListCell as ListCell, AdminListData } from '../../admin/admin-list-data';
import { useAdminListSort } from '../composable/useAdminListSort';
import AdminListRow from './AdminListRow.vue';

const props = defineProps<{ data: AdminListData; url: string; disabled: boolean; selected: string[] }>();
const emit = defineEmits<{ navigate: [url: string]; save: [id: string, cell: ListCell, value: string]; select: [id: string]; selectAll: []; action: [id: string, action: AdminListCapability] }>();
const { showsRank, singleSortUrl, addedSortUrl, singleSortLabel, addedSortLabel, sortIcon } = useAdminListSort(() => props.data.columns, () => props.url);
/** ARIA allows one sorted header at a time: the primary sort carries it. */
const ariaSort = (column: AdminListData['columns'][number]): 'ascending' | 'descending' | undefined => (column.sortRank === 1 && column.sortDirection ? (column.sortDirection === 'asc' ? 'ascending' : 'descending') : undefined);
const selectableRows = computed(() => props.data.rows.filter(row => row.actions.some(action => action.key === 'delete')));
const sortableColumns = computed(() => props.data.columns.filter(column => column.orderable));

</script>

<template>
  <div
    v-if="sortableColumns.length"
    role="group"
    :aria-label="$t('admin.list.sort_by')"
    class="mb-2 flex gap-2 overflow-x-auto px-1 py-1 [scrollbar-width:none] md:hidden"
  >
    <a
      v-for="column in sortableColumns"
      :id="`vue-list-sort-chip-${column.key}`"
      :key="column.key"
      :href="addedSortUrl(column)"
      :aria-label="addedSortLabel(column)"
      :aria-describedby="showsRank && column.sortRank ? `vue-list-sort-chip-${column.key}-priority` : undefined"
      class="relative inline-flex h-9 min-w-11 shrink-0 items-center justify-center gap-1.5 rounded-full border px-3.5 text-[13.5px] font-medium whitespace-nowrap before:absolute before:inset-x-0 before:-inset-y-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
      :class="column.sortDirection ? 'border-accent bg-accent text-accent-foreground' : 'border-border bg-card text-foreground'"
      @click.left.exact.prevent="emit('navigate', addedSortUrl(column))"
    >
      <span
        v-if="showsRank && column.sortRank"
        class="inline-flex size-[15px] items-center justify-center rounded-full bg-primary font-mono text-[10px] font-semibold text-primary-foreground"
        aria-hidden="true"
      >{{ column.sortRank }}</span>
      <span
        v-if="showsRank && column.sortRank"
        :id="`vue-list-sort-chip-${column.key}-priority`"
        class="sr-only"
      >{{ $t('admin.list.sort_priority', { rank: column.sortRank }) }}</span>
      {{ column.label }}
      <i
        v-if="column.sortDirection"
        :class="sortIcon(column)"
        class="text-[11px]"
        aria-hidden="true"
      />
    </a>
  </div>
  <div class="table-container">
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th
              v-if="data.selectable && selectableRows.length"
              class="selectable-column"
            >
              <div class="form-check">
                <input
                  id="vue-list-select-all"
                  type="checkbox"
                  class="form-check-input"
                  autocomplete="off"
                  :aria-label="$t('admin.list.select_all')"
                  :disabled="disabled"
                  :checked="selected.length === selectableRows.length"
                  :indeterminate="selected.length > 0 && selected.length < selectableRows.length"
                  @change="emit('selectAll')"
                >
                <label
                  class="form-check-label"
                  for="vue-list-select-all"
                ><span class="sr-only">{{ $t('admin.list.select_all') }}</span></label>
              </div>
            </th>
            <th
              v-for="column in data.columns"
              :key="column.key"
              class="align-middle"
              :class="column.class"
              :aria-sort="ariaSort(column)"
            >
              <div
                class="flex items-center gap-1.5"
                :class="{ 'justify-center': ['image', 'relation_image', 'boolean'].includes(column.type) }"
              >
                <a
                  v-if="column.orderable"
                  :id="`vue-list-sort-${column.key}`"
                  :href="singleSortUrl(column)"
                  :aria-label="singleSortLabel(column)"
                  :aria-describedby="showsRank && column.sortRank ? `vue-list-sort-${column.key}-priority` : undefined"
                  class="-mx-2 inline-flex h-[26px] items-center gap-1.5 rounded-md px-2 whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                  :class="column.sortDirection ? 'bg-accent text-accent-foreground' : 'hover:text-foreground'"
                  @click.left.exact.prevent="emit('navigate', singleSortUrl(column))"
                  @click.left.shift.exact.prevent="emit('navigate', addedSortUrl(column))"
                >
                  {{ column.label }}
                  <i
                    :class="sortIcon(column) || 'fa-solid fa-sort text-muted-foreground opacity-40'"
                    class="text-[10px]"
                    aria-hidden="true"
                  />
                  <span
                    v-if="showsRank && column.sortRank"
                    class="inline-flex size-[15px] items-center justify-center rounded-full bg-primary font-mono text-[10px] font-semibold text-primary-foreground"
                    aria-hidden="true"
                  >{{ column.sortRank }}</span>
                  <span
                    v-if="showsRank && column.sortRank"
                    :id="`vue-list-sort-${column.key}-priority`"
                    class="sr-only"
                  >{{ $t('admin.list.sort_priority', { rank: column.sortRank }) }}</span>
                </a>
                <template v-else>
                  {{ column.label }}
                </template>
              </div>
            </th>
            <th
              v-if="data.rows.some(row => row.actions.length)"
              class="list-actions"
            >
              {{ $t('admin.label.actions') }}
            </th>
          </tr>
        </thead>
        <tbody>
          <AdminListRow
            v-for="row in data.rows"
            :key="row.id"
            :row="row"
            :columns="data.columns"
            :presentation="data.presentation"
            :selectable="data.selectable && row.actions.some(action => action.key === 'delete')"
            :selected="selected.includes(row.id)"
            :disabled="disabled"
            @save="(id, cell, value) => emit('save', id, cell, value)"
            @select="id => emit('select', id)"
            @action="(id, action) => emit('action', id, action)"
          >
            <template #blade="slotProps">
              <slot
                name="blade"
                v-bind="slotProps"
              />
            </template>
          </AdminListRow>
        </tbody>
      </table>
    </div>
    <slot name="pagination" />
  </div>
</template>
