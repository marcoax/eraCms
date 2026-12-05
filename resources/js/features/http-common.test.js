import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { HTTP, request } from './http-common';

/** Helper: build a fake fetch Response with controllable status/body. */
function mockResponse({ status = 200, body = {} } = {}) {
	return {
		ok: status >= 200 && status < 300,
		status,
		statusText: `status ${status}`,
		json: () => Promise.resolve(body),
	};
}

/** Returns the options object fetch was last called with. */
function lastFetchOptions() {
	return fetch.mock.calls.at(-1)[1];
}

beforeEach(() => {
	document.head.innerHTML = '<meta name="csrf-token" content="test-csrf">';
	vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(mockResponse())));
});

afterEach(() => {
	vi.unstubAllGlobals();
	document.head.innerHTML = '';
});

describe('request – response shape', () => {
	it('returns { data, status } on 2xx, mimicking the legacy axios shape', async () => {
		fetch.mockResolvedValueOnce(mockResponse({ status: 200, body: { foo: 'bar' } }));

		const result = await request('/api/thing');

		expect(result).toEqual({ data: { foo: 'bar' }, status: 200 });
	});

	it('returns data: null on 204 No Content without parsing the body', async () => {
		fetch.mockResolvedValueOnce(mockResponse({ status: 204 }));

		const result = await request('/api/thing', { method: 'DELETE' });

		expect(result).toEqual({ data: null, status: 204 });
	});
});

describe('request – error handling (fetch does not reject on non-2xx)', () => {
	it('throws with error.response.{status,data} on 422, like axios', async () => {
		fetch.mockResolvedValueOnce(
			mockResponse({ status: 422, body: { message: 'Validation failed', errors: { name: ['required'] } } })
		);

		await expect(request('/api/thing', { method: 'POST', data: {} })).rejects.toMatchObject({
			message: 'Validation failed',
			response: { status: 422, data: { message: 'Validation failed', errors: { name: ['required'] } } },
		});
	});

	it('throws on 500 and exposes the parsed body in error.response.data', async () => {
		fetch.mockResolvedValueOnce(mockResponse({ status: 500, body: { message: 'Server error' } }));

		await expect(request('/api/thing')).rejects.toMatchObject({
			response: { status: 500, data: { message: 'Server error' } },
		});
	});
});

describe('request – JSON requests', () => {
	it('sets Content-Type application/json and serializes the body', async () => {
		await request('/api/thing', { method: 'POST', data: { a: 1 } });

		const options = lastFetchOptions();
		expect(options.headers['Content-Type']).toBe('application/json');
		expect(options.body).toBe(JSON.stringify({ a: 1 }));
	});

	it('sends no body when data is omitted', async () => {
		await request('/api/thing');

		expect(lastFetchOptions().body).toBeUndefined();
	});
});

describe('request – query params', () => {
	it('appends params as a query string', async () => {
		await request('/api/thing', { params: { product_id: 5, q: 'red' } });

		expect(fetch.mock.calls.at(-1)[0]).toBe('/api/thing?product_id=5&q=red');
	});

	it('uses & when the url already has a query string', async () => {
		await request('/api/thing?page=2', { params: { sort: 'asc' } });

		expect(fetch.mock.calls.at(-1)[0]).toBe('/api/thing?page=2&sort=asc');
	});

	it('does not touch the url when params is undefined (guards the fetchVariants fix)', async () => {
		await request('/api/thing');

		expect(fetch.mock.calls.at(-1)[0]).toBe('/api/thing');
	});
});

describe('request – CSRF header', () => {
	it('includes X-CSRF-TOKEN from the meta tag', async () => {
		await request('/api/thing');

		expect(lastFetchOptions().headers['X-CSRF-TOKEN']).toBe('test-csrf');
	});

	it('omits X-CSRF-TOKEN entirely when the meta tag is absent', async () => {
		document.head.innerHTML = '';

		await request('/api/thing');

		expect(lastFetchOptions().headers).not.toHaveProperty('X-CSRF-TOKEN');
	});
});

describe('request – FormData / multipart', () => {
	it('does not set Content-Type for FormData and passes the body unchanged', async () => {
		const form = new FormData();
		form.append('file', 'x');

		await request('/api/thing', { method: 'POST', data: form });

		const options = lastFetchOptions();
		// No Content-Type => the browser sets multipart/form-data with the boundary itself.
		expect(options.headers).not.toHaveProperty('Content-Type');
		expect(options.body).toBe(form);
	});
});

describe('HTTP verb helpers', () => {
	it('HTTP.get issues a GET and forwards config (params)', async () => {
		await HTTP.get('/api/thing', { params: { id: 1 } });

		expect(lastFetchOptions().method).toBe('GET');
		expect(fetch.mock.calls.at(-1)[0]).toBe('/api/thing?id=1');
	});

	it('HTTP.post issues a POST with the given data', async () => {
		await HTTP.post('/api/thing', { name: 'x' });

		const options = lastFetchOptions();
		expect(options.method).toBe('POST');
		expect(options.body).toBe(JSON.stringify({ name: 'x' }));
	});

	it('HTTP.delete issues a DELETE', async () => {
		await HTTP.delete('/api/thing');

		expect(lastFetchOptions().method).toBe('DELETE');
	});
});
