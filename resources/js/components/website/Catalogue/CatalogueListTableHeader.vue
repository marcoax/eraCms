<script setup lang="ts">
defineProps<{ storeEnabled: boolean; showPrices: boolean }>();
</script>

<template>
  <tr>
    <th class="col-2">
      {{ $t('store.product.image') }}
    </th>
    <th>{{ $t('store.product.category') }}</th>
    <th>{{ $t('store.product.code') }}</th>
    <th scope="col">
      {{ $t('store.product.product') }}
    </th>

    <th
      v-if="showPrices"
      style="width:100px"
      class="text-center"
    >
      {{ $t('store.product.price') }}
    </th>
    <th
      style="width:100px"
      class="text-center"
    >
      {{ $t('store.product.available') }}
    </th>
    <th
      style="width:100px"
      class="text-center"
    >
      {{ $t('website.view') }}
    </th>
    <th
      v-if="storeEnabled"
      class="text-center"
    >
      {{ $t('store.items.add') }}
    </th>
  </tr>
</template>

