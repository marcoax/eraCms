

<script setup lang="js">
import formatCurrencyApi from '../../../composable/useCurrencyFormatterApi';
const { formatCurrency } = formatCurrencyApi();

const props = defineProps({
	product: {
		type: Object,
		required: true
	}
});
</script>

<template>
  <div class="cart__product-box">
    <del
      v-if="props.product.full_price"
      class="cart__price-full me-1"
    >{{ formatCurrency(props.product.full_price) }}
    </del>
    <span class="cart__product-price">{{ formatCurrency(props.product.price) }}</span>
  </div>
</template>
