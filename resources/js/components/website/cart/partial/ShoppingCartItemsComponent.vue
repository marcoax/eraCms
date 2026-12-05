<template>
  <div class="dropdown-item ">
    <div class="shopping-cart-item">
      <img
        :src="item.product.image_url"
        class="rounded"
      >
      <div class="shopping-cart-item-body">
        <b>{{ item.product.code }} - {{ item.product.title }}</b>
        <div>Qt:{{ item.quantity }}</div>
        <div>{{ $t('store.cart.table.price') }}: {{ formatCurrency(item.product.price) }}</div>
        <i
          class="fas fa-trash shopping-cart-delete"
          @click.prevent.stop="deleteHandler"
        />
      </div>
    </div>
  </div>
</template>

<script>
import formatCurrencyApi from '../repository/CurrencyFormatterApi';

export default {
	props: {
		item: {
			type:Object,
			required:false,
			default:null
		},
		index: {
			type: Number,
			default: Infinity
		},
	},
	emits: ['delete-item'],

	setup() {
		const { formatCurrency } = formatCurrencyApi();
		return { formatCurrency };
	},
	methods: {
		deleteHandler: function() {
			this.$emit('delete-item');
		}
	}
};
</script>
