import { adminRequest } from '../../../admin/admin-request';
import { computed, ref } from 'vue';

export default function useAttributeApi() {
	const items = ref([]);
	const error = ref(null);
	const loading = ref(true);
	adminRequest({ url: window._ADMIN_SERVER_PATH + '/api/advanced-product/attribute_group' }).then((result) => {
		if (result.ok) {
			items.value = result.data;
		} else {
			error.value = result.message;
		}
		loading.value = false;
	});

	const AttributeGroupItems = computed(() => {
		return items.value;
	});

	return {
		AttributeGroupItems,
		error,
		loading,
		items
	};
}