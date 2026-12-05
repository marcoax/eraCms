<script setup lang="ts">
import { computed } from 'vue';
import type { AdminListData } from '../../admin/admin-list-data';

const props = defineProps<{ pagination: AdminListData['pagination']; url: string }>();
const emit = defineEmits<{ navigate: [url: string] }>();
const pages = computed(() => {
    const { currentPage, lastPage } = props.pagination;
    const range = (from: number, to: number): number[] => Array.from({ length: to - from + 1 }, (_, index) => from + index);
    // Match Laravel's default window (three adjacent pages, two end caps).
    if (lastPage < 14) { return range(1, lastPage); }
    if (currentPage <= 7) { return [...range(1, 10), '…', lastPage - 1, lastPage]; }
    if (currentPage > lastPage - 7) { return [1, 2, '…', ...range(lastPage - 9, lastPage)]; }
    return [1, 2, '…', ...range(currentPage - 3, currentPage + 3), '…', lastPage - 1, lastPage];
});
function pageUrl(page: number): string {
    const url = new URL(props.url);
    url.searchParams.set('page', String(page));
    return url.href;
}
</script>

<template>
  <nav
    v-if="pagination.lastPage > 1"
    :aria-label="$t('admin.list.pagination')"
    class="flex flex-wrap items-center gap-3 border-t px-4 py-2 text-[13px] text-muted-foreground"
  >
    <p>{{ $t('admin.list.page_range', { from: pagination.from ?? 0, to: pagination.to ?? 0, total: pagination.total }) }}</p>
    <div class="ml-auto flex items-center gap-1">
      <a
        v-if="pagination.currentPage > 1"
        class="list-page-link"
        :href="pageUrl(pagination.currentPage - 1)"
        rel="prev"
        :aria-label="$t('admin.list.previous')"
        @click.left.exact.prevent="emit('navigate', pageUrl(pagination.currentPage - 1))"
      ><i
        class="fas fa-chevron-left"
        aria-hidden="true"
      /></a>
      <span
        v-else
        class="list-page-link"
        aria-disabled="true"
      ><i
        class="fas fa-chevron-left"
        aria-hidden="true"
      /><span class="sr-only">{{ $t('admin.list.previous') }}</span></span>
      <template
        v-for="(page, index) in pages"
        :key="index"
      >
        <span
          v-if="typeof page === 'string'"
          class="hidden px-1 sm:inline-flex"
          aria-disabled="true"
        >{{ page }}</span>
        <span
          v-else-if="page === pagination.currentPage"
          class="list-page-link hidden sm:inline-flex"
          aria-current="page"
        >{{ page }}</span>
        <a
          v-else
          class="list-page-link hidden sm:inline-flex"
          :href="pageUrl(page)"
          :aria-label="$t('admin.list.go_to_page', { page })"
          @click.left.exact.prevent="emit('navigate', pageUrl(page))"
        >{{ page }}</a>
      </template>
      <a
        v-if="pagination.currentPage < pagination.lastPage"
        class="list-page-link"
        :href="pageUrl(pagination.currentPage + 1)"
        rel="next"
        :aria-label="$t('admin.list.next')"
        @click.left.exact.prevent="emit('navigate', pageUrl(pagination.currentPage + 1))"
      ><i
        class="fas fa-chevron-right"
        aria-hidden="true"
      /></a>
      <span
        v-else
        class="list-page-link"
        aria-disabled="true"
      ><i
        class="fas fa-chevron-right"
        aria-hidden="true"
      /><span class="sr-only">{{ $t('admin.list.next') }}</span></span>
    </div>
  </nav>
</template>
