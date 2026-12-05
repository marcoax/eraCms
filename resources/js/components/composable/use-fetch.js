import { ref } from 'vue';
import { HTTP } from '../../features/http-common';
import { notifyError } from './useNotifier';

export default function useFetch(url, params = {}) {
	const response = ref(null);
	const data = ref([]);
	const meta = ref([]);
	const error = ref(null);
	const loading = ref(null);

	const fetch = async () => {
		loading.value = true;
		try {
			await HTTP.get(url, { params })
				.then((result) => {
					response.value = result;
					data.value = result.data.data;
					meta.value = result.data?.meta;
				})
				.catch((ex) => {
					error.value = ex?.response?.data?.message
						? ex.response.data.message
						: ex.message;
					notifyError(error.value,'error');
				});
		} catch (ex) {
			error.value = ex;
		}
	};
	fetch().finally(() => (loading.value = false));
	return { response, error, loading, fetch, data, meta };
}