<script lang="ts">
export default {
	name: 'CatalogueListTableRow'
};
</script>
<script setup lang="ts">
import { computed,inject,onMounted} from 'vue';
import BaseBoolean from '../../BaseComponent/BaseBoolean.vue';
import BaseStepperComponent from '../../BaseComponent/BaseStepperComponent.vue';
import type Product from '../../types/productType';
import stepperModes from '../../types/stepperMode';
import useStore from '../../composable/useStore';
const { addToCart,cartState,updateQuantityFromStepper } = useStore();

cartState.cartBag = inject('cart_items', []);

interface Props {
  product: Product;
  storeEnabled: boolean;
  showPrices: boolean;
}

const props = defineProps<Props>();

const displayCartQuantity = computed<number>(() => {
	
	const cart_item = cartState.cartBag.find( cart_item => cart_item.code== props.product.code);
	return cart_item?.quantity ?? 0;
});

const handleQuantity = (mode:string) =>{
	if(mode==stepperModes.increment ){
		addToCart(props.product.step);
	}
	else {
		const cart_item = cartState.cartBag.find( cart_item => cart_item.code== props.product.code);
		updateQuantityFromStepper(cart_item,props.product.step,mode);
	}

};

const updateData = ({cart_items}) => {
	cartState.cartBag = cart_items;
};
onMounted(() => {
	cartState.item = props.product;
	cartState.item.product_id = props.product.id;
	
	window.cartBus.on('ADD_ITEM_TO_CART', (payload) => {
		updateData(payload);
    
	});
});
</script>
<template>
  <tr>
    <td class="d-table-cell">
      <img
        :src="product.image_url"
        class="aspect-square w-full object-contain"
        alt=""
        loading="lazy"
      >
    </td>
    <td class="d-table-cell">
      {{ product.category }}
    </td>
    <td class="d-table-cell">
      {{ product.code }}
    </td>
    <td class="d-table-cell">
      <span class="inline-flex items-center gap-2">
        {{ product.title }}
        <span
          v-if="showPrices && product.price_rule_badge"
          class="bg-red-600 px-2 text-sm text-white"
        >{{ product.price_rule_badge }}</span>
      </span>
    </td>

    <td
      v-if="showPrices"
      class="d-table-cell"
    >
      {{ product.price }}
    </td>
    <td class="d-table-cell text-center">
      <base-boolean :status="product.is_active" />
    </td>
    <td class="d-table-cell text-center">
      <a
        :href="product.suggest_url"
        class="inline-flex size-11 items-center justify-center rounded-pill focus-visible:outline-2 focus-visible:outline-accent"
        :aria-label="$t('website.view') + ' ' + product.title"
      ><i
        class="fas fa-eye"
        aria-hidden="true"
      /></a>
    </td>
    <td
      v-if="storeEnabled"
      class="d-table-cell text-center"
      style="
      width:80px"
    >
      <a
        v-if="product.code && product.has_variants"
        :href="product.suggest_url"
      >{{ $t('store.product.choose_an_option') }}</a>
      <base-stepper-component
        v-else-if="product.code"
        :quantity="displayCartQuantity"
        @@update="handleQuantity"
      />
    </td>
  </tr>
</template>

