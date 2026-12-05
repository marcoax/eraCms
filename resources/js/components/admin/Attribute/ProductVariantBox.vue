<template>
  <div class="flex min-w-0 flex-col gap-6">
    <selected-box
      :product-id="product.id"
      :variants="productVariants ?? []"
    />
    <product-variant-list
      :variants="productVariants"
      :error="error"
      :field-errors="fieldErrors"
      :submitted="submitted"
      @delete-variant="deleteItem"
    />
  </div>
</template>
<script setup>
import { onMounted, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import SelectedBox from './ProductAttributeSelectBox.vue';
import ProductVariantList from './ProductVariantList.vue';
import useProductVariantApi from '../repository/ProductVariantRepository.js';

const props = defineProps({
	product: { type: Object, required: true },
	/** The validation errors of the last save, keyed like `variant.12.code`. */
	fieldErrors: { type: [Object, Array], default: () => ({}) },
	/** The variant values the last failed save submitted, keyed by variant id. */
	submitted: { type: [Object, Array], default: () => ({}) }
});

const { t } = useI18n();
const {
	error,
	items: productVariants,
	deleteVariant,
	fetchVariants
} = useProductVariantApi(props.product.id);

onMounted(() => {
	emitterHub.on('reload-combination', fetchVariants);
});

onBeforeUnmount(() => {
	emitterHub.off('reload-combination', fetchVariants);
});

/** Deletes a variant after confirmation; removes the row only once the server deleted it. */
function deleteItem(item) {
	const message = document.createElement('p');
	message.textContent = t('product_variants.delete_combination_message', { combination: item.combination });
	const confirm = {
		title: t('product_variants.delete_combination'),
		html: message.outerHTML,
		yes: t('admin.label.btn_yes'),
		no: t('admin.label.btn_no'),
		destructive: true,
	};
	deleteVariant(item, confirm).then((deleted) => {
		if (deleted) {
			productVariants.value.splice(productVariants.value.findIndex(obj => obj.id === item.id), 1);
		}
	});
}
</script>
