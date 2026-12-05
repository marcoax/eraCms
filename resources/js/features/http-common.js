/**
 * Fetch-based HTTP client mimicking the legacy response shape ({ data, status })
 * and error shape (error.response.{status,data}), so consumers keep working
 * unchanged. Throws on non-2xx responses.
 */
const csrf = () => document.head.querySelector('meta[name="csrf-token"]')?.content;

export async function request(url, { method = 'GET', params, data, headers = {} } = {}) {
	if (params) url += (url.includes('?') ? '&' : '?') + new URLSearchParams(params);

	const isFormData = data instanceof FormData;
	const response = await fetch(url, {
		method,
		headers: {
			'X-Requested-With': 'XMLHttpRequest',
			...(csrf() ? { 'X-CSRF-TOKEN': csrf() } : {}),
			...(isFormData ? {} : { 'Content-Type': 'application/json' }),
			Accept: 'application/json',
			...headers,
		},
		body: data ? (isFormData ? data : JSON.stringify(data)) : undefined,
	});

	const body = response.status === 204 ? null : await response.json().catch(() => null);

	if (!response.ok) {
		// mimic legacy error shape: error.response.{status,data}
		const error = new Error(body?.message ?? response.statusText);
		error.response = { status: response.status, data: body };
		throw error;
	}

	return { data: body, status: response.status }; // mimic legacy response shape
}

export const HTTP = {
	get: (url, config = {}) => request(url, { ...config, method: 'GET' }),
	post: (url, data, config = {}) => request(url, { ...config, data, method: 'POST' }),
	put: (url, data, config = {}) => request(url, { ...config, data, method: 'PUT' }),
	patch: (url, data, config = {}) => request(url, { ...config, data, method: 'PATCH' }),
	delete: (url, config = {}) => request(url, { ...config, method: 'DELETE' }),
};
