<script setup lang="ts">
import { ref } from 'vue';
import type { AdminListData } from '../../admin/admin-list-data';
import AdminMultiselect from './AdminMultiselect.vue';

const props = defineProps<{ data: AdminListData; disabled: boolean }>();
const emit = defineEmits<{ search: [query: URLSearchParams] }>();
const filtersOpen = ref(false);
function confirmSearch(event: Event): void {
    if (props.disabled) { return; }
    const form = event.currentTarget as HTMLFormElement;
    emit('search', new URLSearchParams(Array.from(new FormData(form)) as [string, string][]));
}
function confirmWithEnter(event: KeyboardEvent): void {
    if (!event.defaultPrevented && (event.target as HTMLElement).tagName === 'INPUT') {
        event.preventDefault();
        (event.currentTarget as HTMLFormElement).requestSubmit();
    }
}
</script>

<template>
  <form
    class="search_form"
    @submit.prevent="confirmSearch"
    @keydown.enter="confirmWithEnter"
  >
    <button
      v-if="data.search.fields.length"
      type="button"
      class="btn btn-outline mb-3 w-full sm:hidden"
      :aria-expanded="filtersOpen"
      aria-controls="vue-search-bar"
      @click="filtersOpen = !filtersOpen"
    >
      <i
        class="fas fa-filter"
        aria-hidden="true"
      /> {{ $t('admin.list.filters') }}
      <span
        v-if="data.search.activeCount"
        class="badge bg-primary"
        aria-hidden="true"
      >{{ data.search.activeCount }}</span>
      <span
        v-if="data.search.activeCount"
        class="sr-only"
      >{{ $t('admin.list.active_filters', { count: data.search.activeCount }) }}</span>
    </button>
    <div
      id="vue-search-bar"
      class="mb-3 grid grid-cols-12 gap-2 sm:flex sm:items-start"
      :class="{ 'max-sm:hidden': data.search.fields.length && !filtersOpen }"
    >
      <div
        class="col-span-12 grid grid-cols-12 gap-2 sm:min-w-0 sm:flex-[0_1_calc(var(--search-cells)*16rem)] sm:grid-cols-[repeat(auto-fit,minmax(11rem,1fr))]"
        :style="{ '--search-cells': data.search.fields.length + 1 }"
      >
        <div class="col-span-12 sm:col-span-1">
          <select
            v-once
            :value="data.pagination.perPage"
            name="per_page"
            class="form-select"
            :aria-label="$t('admin.list.page_size')"
          >
            <option
              v-for="size in data.pagination.pageSizes"
              :key="size"
              :value="size"
            >
              {{ $t('admin.label.items_per_page', { items: size }) }}
            </option>
          </select>
        </div>
        <!-- Native drafts stay DOM-owned until a successful response remounts this form. -->
        <div
          v-for="field in data.search.fields"
          :key="field.key"
          v-memo="[field, field.enhanced && disabled]"
          class="min-w-0"
          :class="field.class"
        >
          <AdminMultiselect
            v-if="field.enhanced"
            :id="`vue-search-${field.key}`"
            :name="field.key"
            :options="[...field.options].sort((first, second) => first.label.localeCompare(second.label))"
            :initial-value="field.value"
            :placeholder="field.placeholder"
            :attrs="{ 'aria-label': field.label }"
            :disabled="disabled"
            :suggest="field.suggestUrl ? { url: field.suggestUrl, section: data.section.key, field: field.key } : null"
          />
          <select
            v-else-if="['select', 'null_check', 'relation'].includes(field.type)"
            :id="`vue-search-${field.key}`"
            :name="field.key"
            :value="field.value ?? ''"
            :aria-label="field.label"
            class="form-select"
          >
            <option value="">
              {{ field.placeholder }}
            </option>
            <option
              v-for="option in field.options"
              :key="option.value"
              :value="option.value"
            >
              {{ option.label }}
            </option>
          </select>
          <input
            v-else
            :id="`vue-search-${field.key}`"
            :value="field.value ?? ''"
            :name="field.key"
            :type="field.type"
            :placeholder="field.label"
            :aria-label="field.label"
            class="form-control"
            autocomplete="off"
          >
        </div>
      </div>
      <div class="col-span-12 sm:flex-none">
        <button
          type="submit"
          class="btn btn-outline max-lg:h-[44px]"
        >
          <i
            class="fas fa-search"
            aria-hidden="true"
          /> {{ $t('admin.label.search') }}
        </button>
      </div>
    </div>
  </form>
</template>
