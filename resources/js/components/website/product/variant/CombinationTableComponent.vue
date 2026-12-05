<template>
  <button
    v-for="variant in store.getters.getVariants()"
    :key="'variant_' + variant.id"
    type="button"
    class="product-variant"
    :aria-pressed="store.getters.getVariantId() === variant.id"
    :class="{ unavailable: store.getters.variantIsOutOStock(variant) }"
    @click="store.setters.setVariant(variant)"
  >
    <span class="product-variant-item">
      <span v-if="variant.code"> {{ variant.code }} - </span>{{ variant.combination_label }}
    </span>
    <span class="product-variant-price">
      <product-price :product="variant" />
    </span>
    <span
      class="product-variant-status"
      aria-hidden="true"
    >
      <i
        v-if="store.getters.variantIsOutOStock(variant)"
        class="fas fa-times text-danger"
      />
      <i
        v-else-if="store.state.variant?.id === variant.id"
        class="fas fa-check-circle"
      />
    </span>
    <span
      v-if="store.getters.variantIsOutOStock(variant)"
      class="sr-only"
    >{{ $t('store.product.out_of_stock') }}</span>
  </button>
</template>

<script>
import { inject } from 'vue';
import ProductPrice from '../partial/ProductPrice.vue';
export default {
	name: 'CombinationTableComponent',
	components: {
		ProductPrice
	},
	setup() {
		const store = inject('store');
		return {
			store
		};
	}
};
</script>
