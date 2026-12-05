<script setup lang="js">
import formatCurrencyApi from '../../../composable/useCurrencyFormatterApi';
const { formatCurrency } = formatCurrencyApi();

const props = defineProps({
	fullTotal: {
		type: Number,
		required: true
	},
	total: {
		type: Number,
		required: true
	},
	label: {
		type: String,
		default: null
	}
});
</script>

<template>
  <span
    v-if="props.total < props.fullTotal"
    class="line-total line-total--discounted flex flex-wrap items-center gap-1"
  >
    <span
      v-if="props.label"
      class="line-total__label text-accent font-semibold"
    >{{ props.label }}</span>
    <s
      class="line-total__full text-gray-500 font-normal"
      :title="$t('store.price_rules.line_full_total')"
    >{{ formatCurrency(props.fullTotal) }}</s>
    <span class="line-total__total font-bold">{{ formatCurrency(props.total) }}</span>
  </span>
  <span
    v-else
    class="font-bold"
  >{{ formatCurrency(props.total) }}</span>
</template>
