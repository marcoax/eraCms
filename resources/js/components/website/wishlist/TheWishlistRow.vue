<script setup lang="ts">
import formatCurrencyApi from '../../composable/useCurrencyFormatterApi';
import useStore from '../../composable/useStore';
import useWishlist from '../../composable/useWishlist';

const { formatCurrency } = formatCurrencyApi ();
const { deleteWishlistItem} = useWishlist();
const { addToCart, cartState,notifyProductNotFound } = useStore();

defineProps({
	item: {
		type: Object,
		required: true,
	}
});

const addWishlistItemToCart =(item: Record<string, unknown>) => {
	cartState.item = item;
	if(cartState.item && _.get(cartState.item,'product')) {
		addToCart(item.quantity);
	}
	else {
		notifyProductNotFound(item.product_code);
	}
};
</script>
<template>
  <tr
    role="row"
    class="grid min-w-0 grid-cols-2 items-center gap-3 rounded-card bg-surface p-4 lg:table-row"
  >
    <th
      role="rowheader"
      scope="row"
      class="col-span-2 text-left wrap-anywhere lg:border-t lg:border-ink-150 lg:p-3"
    >
      <span class="block font-mono text-xs font-normal text-ink-700">{{ item.product_code }}</span>
      {{ item.label }}
    </th>
    <td
      role="cell"
      class="lg:border-t lg:border-ink-150 lg:p-3"
    >
      <span class="block text-xs text-ink-700 lg:hidden">{{ $t('store.cart.table.price') }}</span>
      {{ item.price === null ? '—' : formatCurrency(item.price) }}
    </td>
    <td
      role="cell"
      class="lg:border-t lg:border-ink-150 lg:p-3"
    >
      <span class="block text-xs text-ink-700 lg:hidden">{{ $t('store.cart.table.quantity') }}</span>
      {{ item.quantity }}
    </td>
    <td
      role="cell"
      class="col-span-2 lg:border-t lg:border-ink-150 lg:p-3"
    >
      <span
        v-if="item.product?.replaced_code"
        class="text-sm text-ink-750"
      >{{ $t('store.wishlist.replaced_by', { code: item.product.replaced_code }) }}</span>
      <a
        v-else-if="item.product?.is_active && item.variant_choice_url"
        class="btn-pill btn-pill-outline min-h-11 w-full lg:w-auto"
        :href="item.variant_choice_url"
      >{{ $t('store.product.choose_an_option') }}</a>
      <button
        v-else-if="item.product?.is_active"
        type="button"
        class="btn-pill min-h-11 w-full bg-surface-inverse text-surface-inverse-foreground hover:bg-ink-850 lg:w-auto"
        @click="addWishlistItemToCart(item)"
      >
        {{ $t('store.wishlist.add') }}
      </button>
      <span
        v-else
        class="inline-flex rounded-pill bg-page px-3 py-1 text-sm text-ink-750"
      >{{ $t('store.wishlist.unavailable') }}</span>
    </td>
    <td
      role="cell"
      class="col-span-2 lg:border-t lg:border-ink-150 lg:p-3"
    >
      <button
        type="button"
        class="btn-pill btn-pill-outline min-h-11"
        @click="deleteWishlistItem(item.id)"
      >
        {{ $t('store.wishlist.items.delete') }}<span class="sr-only"> {{ item.label }}</span>
      </button>
    </td>
  </tr>
</template>
