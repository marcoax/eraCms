<script setup>
import { onMounted } from 'vue';
import useSearchable from '../../composable/useSearchable';

import BasePaginator from '../../BaseComponent/BasePaginator.vue';
import OrderListTableHeader from './OrderListTableHeader.vue';
import OrderListTableRow from './OrderListTableRow.vue';

const url = window.urlAjaxHandler + '/api/store/orders';
const { state, searchMethod, getData } = useSearchable(url);

onMounted(() => getData(url));
</script>

<template>
  <section
    class="reserved-orders grid min-w-0 gap-3 lg:gap-5"
    aria-labelledby="reserved-orders-title"
  >
    <header class="flex flex-wrap items-center justify-between gap-4">
      <h2
        id="reserved-orders-title"
        class="reserved-orders-heading"
      >
        {{ $t('store.dashboard.your_orders') }}
      </h2>
      <label class="reserved-orders-search">
        <i
          class="fa-solid fa-magnifying-glass shrink-0 text-ink-600"
          aria-hidden="true"
        />
        <span class="sr-only">{{ $t('store.dashboard.search_orders') }}</span>
        <input
          v-model="state.search.word"
          class="min-w-0 flex-1 bg-transparent text-base text-primary placeholder:text-ink-600"
          type="search"
          :placeholder="$t('store.dashboard.search_orders')"
          @input="searchMethod"
        >
      </label>
    </header>
    <div
      :aria-busy="state.loading"
      class="grid gap-3"
    >
      <table
        v-if="state.items.length"
        role="table"
        aria-labelledby="reserved-orders-title"
        class="reserved-orders-table w-full text-left text-primary"
      >
        <thead role="rowgroup">
          <OrderListTableHeader />
        </thead>
        <tbody role="rowgroup">
          <OrderListTableRow
            v-for="order in state.items"
            :key="order.id"
            :order="order"
          />
        </tbody>
      </table>
      <p
        v-if="state.errorMessage"
        role="alert"
        class="m-0 rounded-2xl bg-feedback-error p-4 text-feedback-error-foreground"
      >
        {{ state.errorMessage }}
      </p>
      <BasePaginator
        v-if="!state.loading && !state.errorMessage && (state.meta?.total === 0 || state.meta?.last_page > 1)"
        :data-set="state.meta"
        @changed="getData"
      />
    </div>
  </section>
</template>
