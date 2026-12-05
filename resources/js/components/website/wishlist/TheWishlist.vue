<script setup lang="ts">
import type { PropType } from 'vue';
import TheWishlistHeader from './TheWishlistHeader.vue';
import TheWishlistRow from './TheWishlistRow.vue';
import useWishlist from '../../composable/useWishlist';

const props = defineProps({
  items: { type: Array as PropType<{ id: number }[]>, required: true },
  shopUrl: { type: String, required: true },
  shopLabel: { type: String, required: true },
});

const { stateWishlist } = useWishlist();
stateWishlist.wishlist_items = props.items;
</script>

<template>
  <div
    v-if="stateWishlist.wishlist_items.length === 0"
    class="grid justify-items-center gap-3 rounded-card border border-dashed border-ink-500 p-8 text-center"
  >
    <p class="m-0 text-ink-700">
      {{ $t('store.wishlist.empty') }}
    </p>
    <a
      :href="shopUrl"
      class="btn-pill btn-pill-outline min-h-11"
    >{{ shopLabel }}</a>
  </div>
  <div
    v-else
    class="lg:rounded-card lg:bg-surface lg:p-6"
  >
    <table
      role="table"
      :aria-label="$t('store.wishlist.title')"
      class="block w-full lg:table"
    >
      <thead
        role="rowgroup"
        class="sr-only lg:not-sr-only"
      >
        <TheWishlistHeader />
      </thead>
      <tbody
        role="rowgroup"
        class="grid gap-3 lg:table-row-group"
      >
        <TheWishlistRow
          v-for="item in stateWishlist.wishlist_items"
          :key="item.id"
          :item="item"
        />
      </tbody>
    </table>
  </div>
</template>
