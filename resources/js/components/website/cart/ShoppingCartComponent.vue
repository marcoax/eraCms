<script setup lang="ts">
import { ref,  onMounted} from 'vue';
import cartIcon from './partial/ShoppingCartIconComponent.vue';
const prop =defineProps({
	icon: {
		type: String,
		required: true,
	},
	cartUrl: {
		type: String,
		required: true,
	},
	cart: {
		type: Object,Boolean,
		required:false,
		default:null
	},
});
const items = ref({});
const counterItems = ref(0);

const updateData = ({cart_count, cart_items}) => {
	counterItems.value = cart_count;
	items.value = cart_items;
};

onMounted(() => {
	counterItems.value = prop.cart.cart_items_count;
	cartBus.on('ADD_ITEM_TO_CART', (payload) => {
		updateData(payload);
	});
	cartBus.on('DELETE_ITEM_FROM_CART', ({cart_count}) => {
		counterItems.value = cart_count;
	});
});
</script>
<template>
  <ul class="shopping-cart-box">
    <li class="nav-item dropdown shopping-cart">
      <cartIcon
        :href="cartUrl"
        :counter="counterItems"
        :icon="icon"
      />
    </li>
  </ul>
</template>