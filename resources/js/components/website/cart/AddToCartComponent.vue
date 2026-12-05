<template>
  <div class="form w-full">
    <div class="product-page-add">
      <slot name="label" />
      <div class="product-page-add-input">
        <number-input
          v-model.number="quantity"
          :input-label="$t('store.cart.table.quantity')"
          :min="min"
          :max="max"
          :qty="quantity"
          :step="step"
        />
      </div>
      <button
        type="button"
        class="product-page-add-button"
        :disabled="!store.getters.validateAddProductToCard()"
        @click.prevent.stop="addProductToCart"
      >
        <slot name="btn_label" />
      </button>
    </div>
    <confirm-modal
      :show="modalOpen"
      size="modal-md"
      :can-enlarge="false"
      :close-label="$t('website.close')"
      @close="modalOpen = false"
    >
      <template #modal-header>
        {{ $t("store.alerts.add_success") }}
      </template>
      <template #modal-body>
        <div class="shopping-cart-item-preview flex my-3">
          <img
            v-if="cartItem.image_thumb_url"
            :src="cartItem.image_thumb_url"
            class="shopping-cart-image-preview"
          >
          <div class="shopping-cart-item-body-preview ms-2">
            <b>#{{ cartItem.code }} - {{ cartItem.label }}</b>
            <div>Qt:{{ cartItem.quantity }}</div>
            <div>
              {{ $t("store.cart.table.price") }} :
              <line-total
                :full-total="Number(cartItem.full_total)"
                :total="Number(cartItem.total)"
                :label="cartItem.reduction_label"
              />
              ({{ formatCurrency(cartItem.price) }})
            </div>
          </div>
        </div>
      </template>
      <template #modal-footer="{closeModal}">
        <button
          type="button"
          class="btn btn-primary my-2"
          @click="closeModal"
        >
          {{ $t("store.cart.continue") }}
        </button>
        <button
          type="button"
          class="btn btn-accent"
          @click.prevent="gotToCart"
        >
          {{ $t("store.cart.checkout") }}
        </button>
      </template>
    </confirm-modal>
  </div>
</template>
<script setup>
import { inject, onMounted, onUnmounted, ref, watch } from 'vue';
import useStore from '../../composable/useStore';
import formatCurrencyApi from '../../composable/useCurrencyFormatterApi';
import ConfirmModal from '../../BaseComponent/ModalComponent.vue';
import NumberInput from '../../BaseComponent/InputNumberComponent.vue';
import LineTotal from './partial/LineTotal.vue';

const props = defineProps({
	product: { type: Object, required: true },
	max: { type: Number, default: Infinity },
	min: { type: Number, default: 0 },
	step: { type: Number, default: 1 },
	qty: { type: Number, default: 1 },
	value: { type: Number, default: 1 },
});
const store = inject('store');
const { addToCart, gotToCart } = useStore();
const { formatCurrency } = formatCurrencyApi();
const quantity = ref(props.value || props.min);
const modalOpen = ref(false);
const cartItem = ref({});

watch([() => store.getters.getVariantId(), () => props.value], () => {
	quantity.value = props.value || props.min;
});

async function addProductToCart() {
	if (!store.getters.validateAddProductToCard()) return;
	const cart = await addToCart(quantity.value, {
		product_id: props.product.id,
		product_variant_id: store.getters.getVariantId(),
	});
	if (cart) modalOpen.value = true;
}

function updateModal({ cart_items }) {
	const variantId = store.getters.getVariantId();
	cartItem.value = cart_items.find(item => variantId
		? item.product_variant_id === variantId
		: item.product_id === props.product.id) ?? {};
}

onMounted(() => window.cartBus.on('ADD_ITEM_TO_CART', updateModal));
onUnmounted(() => window.cartBus.off('ADD_ITEM_TO_CART', updateModal));
</script>
