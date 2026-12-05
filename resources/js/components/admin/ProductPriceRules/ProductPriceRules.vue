<script setup>
import useProductDiscount from '../composable/useProductDiscount';
import ProductPriceRulesItem from './ProductPriceRulesItem.vue';
const { stateProductDiscount} = useProductDiscount();
</script>

<template>
  <div class="table-responsive">
    <h3>{{ $t('product_rules.rules_list') }}</h3>
    <table class="table table-striped table-list">
      <thead>
        <tr>
          <th>
            {{ $t('product_rules.rules') }}
          </th>
          <th>
            {{ $t('product_rules.amount') }}
          </th>
          <th> {{ $t('product_rules.from_quantity') }}</th>
          <th>{{ $t('product_rules.to_quantity') }}</th>
          <th>{{ $t('product_rules.is_active') }}</th>
          <th>{{ $t('product_rules.action') }}</th>
        </tr>
      </thead>
      <tbody>
        <ProductPriceRulesItem
          v-for="price_rule in stateProductDiscount.items"
          :key="'price_rule'+price_rule.id"
          :item="price_rule"
        />
      </tbody>
    </table>
  </div>
</template>

