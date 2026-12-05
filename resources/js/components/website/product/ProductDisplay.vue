<template>
  <div class="product-page-media">
    <div class="product-page-image dots">
      <img
        v-if="store.getters.getImage()"
        class="size-full object-cover"
        :src="store.getters.getImage()"
        :alt="product.display_label"
      >
      <span
        v-if="product.on_sale"
        class="catalog-badge catalog-badge-lg bg-accent"
      >
        {{ $t('store.product.on_sale') }}
      </span>
    </div>
  </div>
  <div class="product-page-card">
    <product-heading :product="product" />
    <div
      v-if="!store.getters.requiresVariant() || store.getters.getVariantId()"
      class="product-page-price"
    >
      <product-price :product="store.getters.getProductItemForPrice()" />
    </div>
    <slot name="price-rules" />
    <div
      v-if="store.getters.getVariantId()"
      class="eyebrow product-page-variant"
    >
      {{ store.state.variant.combination_label }}
    </div>
    <product-combination v-if="store.getters.requiresVariant()" />
    <wishlist-add-button
      v-if="storeEnabled && wishlistEnabled && product.code"
      class="product-page-wishlist"
    />
    <div
      v-if="storeEnabled && product.code"
      class="product-page-add-to-card"
    >
      <cart-add-item
        :product="product"
        :min="selectedProduct.min_quantity"
        :step="selectedProduct.quantity_step"
        :max="selectedProduct.max_quantity"
        :value="selectedProduct.min_quantity"
      >
        <template #btn_label>
          {{ $t('store.items.add') }}
        </template>
      </cart-add-item>
    </div>
  </div>
</template>

<script setup>
import {computed, inject} from 'vue';
import ProductPrice from './partial/ProductPrice.vue';
import ProductHeading from './partial/ProductHeading.vue';
import ProductCombination from './variant/ProductCombinationComponet.vue';
import CartAddItem from '../cart/AddToCartComponent.vue';
import WishlistAddButton from '../wishlist/WishlistAddButton.vue';

const props = defineProps({
	product: { type: Object, required: true },
	storeEnabled: { type: Boolean, default: false },
	wishlistEnabled: { type: Boolean, default: false },
});
const store = inject('store');
store.setters.init(props.product);
const selectedProduct = computed(() => store.getters.getVariantId() ? store.getters.getVariant() : props.product);
</script>
