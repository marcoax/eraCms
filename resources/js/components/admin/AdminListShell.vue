<script setup lang="ts">
import { computed, ref, onBeforeUnmount } from 'vue';
import { useAdminList } from '../composable/useAdminList';
import { useAdminListMutations } from '../composable/useAdminListMutations';
import AdminListTable from './AdminListTable.vue';
import AdminListSearch from './AdminListSearch.vue';
import AdminListPagination from './AdminListPagination.vue';
import AdminListBlade from './AdminListBlade.vue';
import AdminListToolbar from './AdminListToolbar.vue';
import { notify } from '../composable/useNotifier';
import i18n from '../../admin/i18n/i18n';

const props = defineProps<{ dataUrl: string; label: string }>();
const root = ref<HTMLElement | null>(null);
const list = useAdminList(props.dataUrl);
const { data, loading, error, refreshFailed, appliedUrl, revision, selected, navigate, search, refresh } = list;
const { pending, save, rowAction, select, selectAll, removeSelected } = useAdminListMutations(list, root);
const busy = computed(() => loading.value || pending.value);
const bulkDeleteIconClass = computed(() => {
    switch (data.value?.presentation.iconSet) {
    case 'fontello': return 'icon-trash';
    case 'mi': return 'material-icons';
    case 'mdi': return 'mdi mdi-trash';
    default: return 'fa-solid fa-trash';
    }
});
let disposed = false;
onBeforeUnmount(() => { disposed = true; });
async function modalSaved(): Promise<void> {
    if (disposed) { return; }
    notify(i18n.global.t('admin.message.data_updated'));
    await refresh();
}
let tabbing = false;
function blockWhileLoading(event: Event): void {
    if (event instanceof KeyboardEvent) { tabbing = event.type === 'keydown' && event.key === 'Tab'; }
    else if (event.type === 'click') { tabbing = false; }
    if (busy.value) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}
</script>

<template>
  <section
    ref="root"
    class="relative"
    data-admin-list-vue
    :aria-busy="busy"
  >
    <div
      :inert="busy"
      @click.capture="blockWhileLoading"
      @keydown.capture="blockWhileLoading"
      @keyup.capture="blockWhileLoading"
      @submit.capture="blockWhileLoading"
      @change.capture="blockWhileLoading"
    >
      <div class="action-bar flex items-center gap-3 py-[1em]">
        <h1 class="m-0 text-[22px] font-semibold text-foreground">
          {{ data?.section.label ?? label }}
        </h1>
        <span
          v-if="data"
          class="list-count shrink-0"
          role="status"
        >{{ data.pagination.total }}</span>
        <AdminListToolbar
          v-if="data"
          :data="data"
          :disabled="busy"
          @placeholder-content-generated="refresh"
        />
      </div>
      <div
        v-if="error"
        class="alert alert-danger"
        role="alert"
      >
        {{ error }}
        <button
          v-if="refreshFailed"
          type="button"
          class="btn btn-outline"
          :aria-label="$t('admin.list.retry_refresh')"
          @click="refresh"
        >
          {{ $t('admin.list.retry_refresh') }}
        </button>
      </div>
      <template v-if="data">
        <slot
          name="header"
          :extension="data.extensions.header"
        >
          <AdminListBlade
            v-if="data.extensions.header"
            :key="revision"
            :html="data.extensions.header.html"
          />
        </slot>
        <AdminListSearch
          :key="revision"
          :data="data"
          :disabled="busy"
          @search="search"
        />
        <div
          v-if="!data.rows.length"
          class="alert alert-info flex justify-center mt-3"
        >
          {{ $t('admin.message.no_item_found') }}
        </div>
        <AdminListTable
          v-else
          :key="revision"
          :data="data"
          :url="appliedUrl"
          :disabled="busy"
          :selected="selected"
          @save="(id, cell, value) => save(id, cell, value, tabbing)"
          @action="rowAction"
          @select="select"
          @select-all="selectAll"
          @navigate="navigate"
        >
          <template #pagination>
            <AdminListPagination
              :pagination="data.pagination"
              :url="appliedUrl"
              @navigate="navigate"
            />
          </template>
          <template #blade="slotProps">
            <slot
              name="blade"
              v-bind="slotProps"
            />
          </template>
        </AdminListTable>
        <div
          v-if="selected.length"
          class="list-bulk-bar"
        >
          <span>{{ $t('admin.list.selected_rows') }}: <span class="font-mono">{{ selected.length }}</span></span>
          <button
            type="button"
            class="btn btn-outline-danger"
            :disabled="busy"
            @click="removeSelected"
          >
            <i
              :class="bulkDeleteIconClass"
              aria-hidden="true"
            >{{ data.presentation.iconSet === 'mi' ? 'trash' : '' }}</i>
            <span class="max-md:sr-only">{{ $t('admin.label.delete') }}</span>
          </button>
        </div>
      </template>
    </div>
    <div
      v-if="loading"
      class="absolute inset-0 z-30 flex items-center justify-center bg-card/70"
      role="status"
      :aria-label="$t('admin.label.loading')"
    >
      <i
        class="fas fa-spinner fa-spin text-primary"
        aria-hidden="true"
      />
    </div>
  </section>
  <slot
    name="modal"
    :saved="modalSaved"
  />
</template>
