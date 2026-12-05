
<script setup>
import {provide,onMounted} from 'vue';
import ProductAddDiscount from './ProductAddDiscount.vue';
import ProductPriceRules from './ProductPriceRules.vue';
import useProductDiscount from '../composable/useProductDiscount';

const { stateProductDiscount} = useProductDiscount();

const props = defineProps({
	product: {
		type:Object,
		required:true
	},
	rules:{
		type:Object,
		required:true
	}
});

onMounted( () =>{
	stateProductDiscount.items=props.product.price_rules;
});

provide(/* key */ 'rules', /* value */ props.rules);
</script>
<template>
  <div class="flex min-w-0 flex-col gap-4">
    <ProductAddDiscount :code="product.code" />
    <ProductPriceRules :product="stateProductDiscount.items" />
  </div>
</template>
