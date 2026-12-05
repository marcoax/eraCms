<template>
  <div class="product-combinations-dropdown">
    <select
      v-bind="$attrs"
      :value="selectedCombination[index]"
      @change="setItem"
    >
      <option value="">
        {{ $t("store.product.choose_an_option") }}
      </option>
      <option
        v-for="option in items"
        :key="'option_'+option.id"
        :value="option.id"
      >
        {{ option.label }}
      </option>
    </select>
  </div>
</template>

<script setup>
defineOptions({ inheritAttrs: false });

const props = defineProps({
	items: { type: [Array, Object], required: true },
	index: { type: Number, default: 0 },
	selectedCombination: { type: Array, required: true },
	variants: { type: Array, default: null },
});

function setItem(event) {
	const item = props.items.find(option => String(option.id) === event.target.value);
	window.cartBus.emit('SET_VARIANT_ATTRIBUTE', { item, index: props.index });
}
</script>
