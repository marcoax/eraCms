<script setup>
import formatCurrencyApi from '../../composable/useCurrencyFormatterApi';
import CouponComponent from './CouponComponent.vue';

defineProps({
  cart: { type: Object, required: true },
  cartUrl: { type: String, required: true },
  itemQuantity: { type: Number, required: true },
});
defineEmits(['delete-coupon']);

const { formatCurrency } = formatCurrencyApi();
</script>

<template>
  <div class="cart-side">
    <div class="cart-summary-card">
      <div class="cart-summary-line cart-item">
        <span class="label">{{ itemQuantity }} {{ $t('store.cart.number_of_items') }} </span>
        <span class="value">{{ formatCurrency(cart.quote.products) }}</span>
      </div>
      <div
        v-if="cart.discount_code"
        class="cart-summary-line cart-discount"
      >
        <span class="label">{{ $t('store.order.discount.title') }}<br><strong class="text-primary">{{
          cart.discount_label
        }}</strong></span>
        <span class="value">{{ formatCurrency(cart.quote.discount) }}<br><button
          type="button"
          class="cursor-pointer font-sans text-[13px] text-accent underline-offset-4 hover:underline"
          @click="$emit('delete-coupon')"
        >{{ $t('store.order.discount.delete') }}</button></span>
      </div>
      <div
        v-if="cart.quote.shipping !== null"
        class="cart-summary-line cart-ship"
      >
        <span class="label">{{ $t('store.order.shipping_cost') }}</span>
        <span class="value">{{ cart.quote.shipping > 0 ? formatCurrency(cart.quote.shipping) : $t('store.shipping.free_label') }}</span>
      </div>
      <div
        v-if="cart.quote.payment_fee"
        class="cart-summary-line cart-payment-fee"
      >
        <span class="label">{{ $t('store.order.payment') }}</span>
        <span class="value">{{ formatCurrency(cart.quote.payment_fee) }}</span>
      </div>
      <div
        v-if="cart.quote.tax === null || cart.quote.tax"
        class="cart-summary-line cart-tax"
      >
        <span class="label">{{ $t('store.order.tax_amount') }}</span>
        <span class="value">{{ cart.quote.tax === null ? $t('store.order.tax_next_step') : formatCurrency(cart.quote.tax) }}</span>
      </div>
      <div class="cart-summary-totals">
        <div class="cart-summary-line cart-total">
          <span class="label">{{ $t('store.cart.total') }}&nbsp;({{ $t('store.cart.with_tax') }})</span>
          <span class="value">{{ formatCurrency(cart.quote.total) }}</span>
        </div>
      </div>
      <a
        v-if="cart.order_is_placeable"
        class="cart-cta cart-checkout"
        :href="cartUrl"
      >{{ $t('store.cart.buy') }}</a>
    </div>
    <coupon-component />
  </div>
</template>
