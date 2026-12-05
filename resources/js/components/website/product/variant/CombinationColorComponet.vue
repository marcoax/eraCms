<template>
  <div class="product-combinations-list">
    <button
      v-for="item in items"
      :key="`color_${item.id}`"
      type="button"
      class="product-combinations-list-item product-combinations-list-item-color"
      :class="{active:is_selected(item)}"
      :aria-label="item.label"
      :aria-pressed="Boolean(is_selected(item))"
      @click="setItem(item)"
    >
      <span
        class="product-combinations-list-color"
        :style="'background-color:' + item.color"
      />
    </button>
  </div>
</template>

<script lang="ts">
export default {
	props: {
		items: {
			type: Object,
			required:false,
			default: null
		},
		index: {
			type: Number,
			required:false,
			default: 0
		},
		selectedCombination: {
			type: Array,
			required:false,
			default: null
		}
	},
	methods: {
		is_selected(item) {
			return (this.selectedCombination) ? (this.selectedCombination[this.index] == item.id) : null;
		},
		setItem(item) {
			cartBus.emit('SET_VARIANT_ATTRIBUTE', { item: item, index: this.index });
		}
	}
};
</script>
