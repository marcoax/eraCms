<script lang="ts">
export default {
	name: 'CatalogueListThumbItem'
};
</script>
<script setup lang="ts">

import BaseBoolean from '../../BaseComponent/BaseBoolean.vue';
import type Product from '../../types/productType';
 
interface Props {
  product: Product;
  showPrices: boolean;
}
defineProps<Props>();

</script>
<template>
  <article class="flex min-w-0 flex-col overflow-hidden rounded-card bg-surface">
    <img
      v-if="product.image_url"
      class="aspect-square w-full object-cover"
      :src="product.image_url"
      alt=""
      loading="lazy"
    >
    <div class="grid flex-1 content-start gap-2 p-4">
      <p class="m-0 font-mono text-xs text-ink-700">
        {{ product.category }} · {{ product.code }}
      </p>
      <h2 class="m-0 font-sans text-lg font-semibold wrap-anywhere">
        <a
          v-if="product.is_active"
          class="text-primary underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-accent"
          :href="product.suggest_url"
        >{{ product.title }}</a>
        <template v-else>
          {{ product.title }}
        </template>
      </h2>
      <div
        v-if="showPrices"
        class="flex flex-wrap items-center gap-2 font-semibold"
      >
        {{ product.price }}
        <span
          v-if="product.price_rule_badge"
          class="rounded-pill bg-accent px-2 py-1 text-xs text-white"
        >{{ product.price_rule_badge }}</span>
      </div>
      <BaseBoolean
        v-if="!product.is_active"
        :status="product.is_active"
      />
    </div>
  </article>
</template>
