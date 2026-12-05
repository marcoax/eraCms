<script setup>
import formatCurrencyApi from '../../../composable/useCurrencyFormatterApi';
const { formatCurrency } = formatCurrencyApi();
defineProps( {
	product: {
		type: Object,
		required: true,
	}
});
</script>
<template>
  <del
    v-if="product.full_price"
    class="product-page-price-full"
  >
    {{ formatCurrency(product.full_price) }}
  </del>
  <span class="product-page-price-final">
    {{ formatCurrency(product.price) }}</span>
</template>