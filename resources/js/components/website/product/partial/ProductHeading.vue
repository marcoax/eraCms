<script setup>
defineProps({
	product: {
		type: Object,
		required: true,
	},
});
</script>

<template>
  <div class="product-page-heading">
    <span class="eyebrow product-page-code">
      {{ [product.category, product.code && `${$t('store.product.sku')}: ${product.code}`].filter(Boolean).join(' · ') }}
    </span>
    <h1 class="product-page-title">
      {{ product.title }}
    </h1>
  </div>
</template>
