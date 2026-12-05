<template>
  <div class="product-combinations-wrap">
    <template v-if="groups.length>2">
      <!-- display combination table if product has more than 2 attributes groups -->
      <CombinationTableComponent />
    </template>
    <!-- otherwise display combination on group type basis -->
    <template v-else>
      <div
        v-for="(group, index) in groups"
        :key="`${group.id}_group`"
        class="product-combinations"
      >
        <CombinationGroupHeader
          :id="`product-attribute-${group.id}`"
          :item="group"
          :attribute="group.type === 'dropdown' ? '' : getCurrentAttribute(group, index)"
        />
        <component
          :is="groupTypeComponents[group.type]"
          v-bind="group.type === 'dropdown' ? { 'aria-labelledby': `product-attribute-${group.id}` } : {}"
          :items="group.attributes"
          :index="index"
          :variants="variants"
          :selected-combination="selectedCombination"
        />
      </div>
    </template>
    <div
      class="product-combinations-alert"
      role="status"
    >
      {{ store.getters.variantIsOutOStock(store.state.variant) ? $t('store.alerts.variant_unavailable') : '' }}
    </div>
  </div>
</template>

<script setup>
import { computed, inject, onMounted } from 'vue';
import ColorComponent from './CombinationColorComponet.vue';
import TextComponent from './CombinationTextComponent.vue';
import DropdownComponent from './CombinationDropdownComponent.vue';
import CombinationGroupHeader from './CombinationGroup.vue';
import CombinationTableComponent from './CombinationTableComponent.vue';

defineProps({
	combinations: {
		type: Object,
		required: false,
		default: null
	}
});

const store = inject('store');
const groupTypeComponents = { color: ColorComponent, text: TextComponent, dropdown: DropdownComponent };
const groups = computed(() => store.getters.getCombinations().groups);
const variants = computed(() => store.getters.getCombinations().variants);
const selectedCombination = computed(() => store.state.selectItemPath);

const setCurrentItem = () => {
	const selectedVariant = variants.value.find((element) => element.combination_path == store.getters.getSelectedItemPath());
	store.setters.setVariant(selectedVariant ?? '');
};

const setCombination = (item, index) => {
	if (!item) {
		store.state.selectItemPath[index] = '';
	} else {
		store.setters.setSelectedItemPath(index, item);
	}
	setCurrentItem();
};

/**
 * Label of the attribute selected in the group, shown in the header of groups whose control
 * does not display it (a dropdown does). The path holds ids as strings or numbers.
 */
const getCurrentAttribute = (group, index) => {
	const attribute = group.attributes.find((element) => element.id == store.state.selectItemPath[index]);
	return attribute ? attribute.label : '';
};

onMounted(() => {
	window.cartBus.on('SET_VARIANT_ATTRIBUTE', ({ item, index }) => {
		setCombination(item, index);
	});
});
</script>
