
<script setup lang="ts">
const props = defineProps({
	icon: {
		type: String,
		required: true
	},
	counter:{
		type:Number,
		default:0
	},
	isMobile:{
		type:Boolean,
		required:false,
		default:false
	}
});
</script>
<template>
  <a
    id="shoppingDropdownMenuLink"
    class="nav-link dropdown-toggle group"
    aria-haspopup="true"
    aria-expanded="false"
  >
    <i :class="props.icon" />
    <span
      v-show="props.counter"
      class="shopping-cart-count badge  text-white"
    >{{ props.counter }}</span>
  </a>
</template>
