<script setup>
import NumberInput from '../../BaseComponent/InputNumberComponent.vue';
import formatCurrencyApi from '../../composable/useCurrencyFormatterApi';
import useCartResume from '../../composable/useCartResume';
import CartSummaryCard from './CartSummaryCard.vue';
import ProductPrice from './partial/DisplayPriceComponent.vue';
import LineTotal from './partial/LineTotal.vue';

const props = defineProps({
  cartUrl: { type: String, required: true },
  cartData: { type: Object, default: null },
  backUrl: { type: String, default: '' },
  title: { type: String, default: '' },
});

const { formatCurrency } = formatCurrencyApi();
const { cart, items, itemQuantity, updateCartItem, deleteCartItem, deleteCartCoupon } = useCartResume(props.cartData);
</script>

<template>
  <div class="cart-heading">
    <h1 class="home-title-hero">
      {{ title }}
    </h1>
    <span
      v-if="items.length"
      class="cart-count"
    >{{ itemQuantity }} {{ $t('store.cart.number_of_items') }}</span>
  </div>
  <div
    v-if="items.length==0"
    class="cart-empty"
  >
    <span
      class="cart-empty__icon"
      aria-hidden="true"
    >
      <svg
        width="22"
        height="22"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
      ><path d="M5 7h14l-1.5 12h-11z" /><path d="M9 7a3 3 0 0 1 6 0" /></svg>
    </span>
    <span class="cart-empty__text">{{ $t('store.cart.empty') }}</span>
    <a
      v-if="backUrl"
      :href="backUrl"
      class="cart-empty__back"
    >{{ $t('store.cart.back') }}</a>
  </div>
  <template v-else>
    <div class="cart-layout">
      <div class="cart-lines">
        <div
          v-for="item in items"
          :key="item.id"
          class="cart-line"
        >
          <a
            :href="item.product.url"
            class="cart-line__image"
            tabindex="-1"
            aria-hidden="true"
          >
            <img
              :src="item.image_thumb_url"
              :alt="item.label"
            >
          </a>
          <div class="cart-line__info">
            <a
              :href="item.product.url"
              class="cart-line__name"
            >{{ item.label }}</a>
            <span class="cart-line__code">{{ item.product?.code }}</span>
            <product-price
              :product="item"
              class="cart-line__price"
            />
          </div>
          <div class="cart-line__bottom">
            <number-input
              :hide-decrease-btn="false"
              :hide-increase-btn="false"
              :qty="parseInt(item.quantity)"
              :max="item.product.max_quantity"
              :min="item.product.min_quantity"
              :step="item.product.quantity_step"
              :input-label="`${$t('store.cart.table.quantity')}: ${item.label}`"
              class="cart-stepper"
              @update:model-value="updateCartItem($event,item)"
            />
            <div class="product-price-total cart-line__total">
              <line-total
                :full-total="Number(item.full_total)"
                :total="Number(item.total)"
                :label="item.reduction_label"
              />
            </div>
          </div>
          <button
            type="button"
            class="cart-line__remove"
            :aria-label="`${$t('store.items.remove')}: ${item.label}`"
            @click="deleteCartItem(item.id)"
          >
            <svg
              width="14"
              height="14"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              aria-hidden="true"
            ><path d="M6 6l12 12M18 6L6 18" /></svg>
          </button>
        </div>
      </div>

      <cart-summary-card
        :cart="cart"
        :cart-url="cartUrl"
        :item-quantity="itemQuantity"
        @delete-coupon="deleteCartCoupon"
      />
    </div>
    <div class="cart-bar">
      <span class="cart-bar__total">{{ $t('store.cart.total') }} {{ $t('store.cart.with_tax') }}<strong>{{ formatCurrency(cart.quote.total) }}</strong></span>
      <a
        v-if="cart.order_is_placeable"
        class="cart-cta"
        :href="cartUrl"
      >{{ $t('store.cart.buy') }}</a>
    </div>
  </template>
</template>
