<template>
  <div class="product-combinations-list">
    <button
      v-for="item in items"
      :key="`text_${item.id}`"
      type="button"
      class="product-combinations-list-item"
      :class="{active:is_selected(item),'unavailable': is_available(item)}"
      :aria-pressed="Boolean(is_selected(item))"
      @click="setItem(item)"
    >
      {{ item.label }}
    </button>
  </div>
</template>

<script>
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
		},
		variants: {
			type: Array,
			required:false,
			default: null
		}
	},
	methods: {
		is_selected(item) {
			return (this.selectedCombination) ? (this.selectedCombination[this.index] == item.id) : null;
		},
		is_available(item) {
			if (!this.selectedCombination) return false;
			const path = this.selectedCombination.join('_');
			if(this.selectedCombination[this.index]==item.id){
				const a = this.variants.find((element) => element.combination_path == path);
				if(_.isUndefined(a)) return true;
			}
			return false;
		},
		setItem(item) {
			cartBus.emit('SET_VARIANT_ATTRIBUTE', { item: item, index: this.index });
		}
	}
};
</script>
