<script setup>
import { useI18n } from 'vue-i18n';
import useCoupon from '../../composable/useCoupon';
import { notifyConfirm } from '../../composable/useNotifier';
defineProps({
  removeOnly: {type: Boolean, default: false},
});
const {coupon, error, addCoupon, removeDiscount} = useCoupon();
const { t } = useI18n();
const confirmRemoval = () => notifyConfirm(
  t('store.order.discount.delete_coupon'),
  '<h4>' + t('store.order.discount.are_you_sure_to_remove') + '</h4>',
  t('website.btn_yes'),
  t('website.btn_no'),
).then(result => {
  if (result.isConfirmed) removeDiscount();
});
</script>
<template>
  <button
    v-if="removeOnly"
    type="button"
    class="text-danger"
    @click="confirmRemoval"
  >
    {{ $t('store.order.discount.delete') }}
  </button>
  <div
    v-else
    class="cart-coupon cart__discount"
  >
    <label
      for="coupon"
      class="cart-coupon__label"
    >{{ $t('store.order.discount.add') }}</label>
    <div
      v-if="error"
      class="cart__discount__error text-sm text-accent"
      role="alert"
    >
      {{ $t('store.order.discount.invalid') }}
    </div>
    <div class="cart-coupon__row">
      <input
        id="coupon"
        v-model="coupon"
        type="text"
        :placeholder="$t('store.order.discount.enter')"
        @focus="error=false"
        @keydown.enter.prevent="addCoupon"
      >
      <button
        type="button"
        @click="addCoupon"
      >
        {{ $t('store.order.discount.apply') }}
      </button>
    </div>
  </div>
</template>
