import { computed, ref } from 'vue';
import { adminRequest } from '../../../admin/admin-request';

export default function useProductVariantApi(productId) {
    
	const data = ref(null);
	const loading = ref(false);
	const error = ref(null);
	const product_id = productId;

	const items = computed(() => {
		return data.value;
	});
    
	/** Loads product variants; a failed refresh preserves the existing list and ends loading. */
	const fetchVariants = async (params) => {
		clearApi();
		const url = `${window._ADMIN_SERVER_PATH}/api/advanced-product/product/${product_id}/variant`;
		const result = await adminRequest({ url, data: params, notifyError: false });
		if (result.ok) {
			data.value = result.data;
		} else {
			error.value = result.message || null;
		}
		loading.value = false;
	};
    
	/**
     * Deletes a variant once the operator accepts `confirm`; resolves `true` only when the server deleted it.
     *
     * @param item
     * @param confirm  {title, html, yes, no} for the confirmation dialog
     * @returns {Promise<boolean>}
     */
	const deleteVariant = async (item, confirm) => {
		clearApi();
		const url = `${window._ADMIN_SERVER_PATH}/api/advanced-product/product/${product_id}/variant/${item.id}`;
		const result = await adminRequest({ url, method: 'DELETE', confirm, notifyError: false });
		if (!result.ok) {
			error.value = result.message || null;
		}
		loading.value = false;
		return result.ok;
	};
    
	/**
     * clear api status
     */
	const clearApi = () => {
		loading.value = true;
		error.value = null;
	};
    
	fetchVariants({ product_id }).finally(() => (loading.value = false));
   
	return {
		items,
		loading,
		error,
		fetchVariants,
		deleteVariant
	};
}