import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { request } from '../features/http-common';
import LocalStorageManager from './LocalStorageManager';
import NetworkManager from './NetworkManager';

vi.mock('../features/http-common', () => ({ request: vi.fn() }));
vi.mock('./LocalStorageManager', () => ({
	default: { getJwtToken: vi.fn(), getLocale: vi.fn() },
}));

beforeEach(() => {
	vi.stubGlobal('alert', vi.fn());
	LocalStorageManager.getJwtToken.mockReturnValue(null);
});

afterEach(() => {
	vi.clearAllMocks();
	vi.unstubAllGlobals();
});

describe('NetworkManager.httpClient', () => {
	it('forwards url/method/data/params to the fetch client', async () => {
		request.mockResolvedValueOnce({ data: {}, status: 200 });
		const nm = new NetworkManager();

		await nm.httpClient({ url: '/api/v3/user', method: 'POST', data: { a: 1 }, params: { b: 2 } });

		expect(request).toHaveBeenCalledWith('/api/v3/user', expect.objectContaining({
			method: 'POST', data: { a: 1 }, params: { b: 2 },
		}));
	});

	it('attaches a Bearer Authorization header when a JWT is stored', async () => {
		LocalStorageManager.getJwtToken.mockReturnValue('jwt-123');
		request.mockResolvedValueOnce({ data: {}, status: 200 });
		const nm = new NetworkManager();

		await nm.httpClient({ url: '/api/v3/user', method: 'POST' });

		expect(request.mock.calls[0][1].headers).toEqual({ Authorization: 'Bearer jwt-123' });
	});

	it('sends empty headers when no JWT is stored', async () => {
		request.mockResolvedValueOnce({ data: {}, status: 200 });
		const nm = new NetworkManager();

		await nm.httpClient({ url: '/api/v3/user' });

		expect(request.mock.calls[0][1].headers).toEqual({});
	});
});

describe('NetworkManager.request', () => {
	it('resolves with the response on success', async () => {
		const response = { data: { data: { id: 1 } }, status: 200 };
		request.mockResolvedValueOnce(response);
		const nm = new NetworkManager();

		await expect(nm.request({ url: '/api/v3/user', method: 'POST' })).resolves.toBe(response);
	});

	it('rejects with error.response on a 422 validation error', async () => {
		const errResponse = { status: 422, data: { message: 'Invalid' } };
		request.mockRejectedValueOnce(Object.assign(new Error('Invalid'), { response: errResponse }));
		const nm = new NetworkManager();

		await expect(nm.request({ url: '/api/v3/user', method: 'POST' })).rejects.toBe(errResponse);
	});

	it('alerts and rejects with the error on a 401', async () => {
		const error = Object.assign(new Error('Unauthorized'), {
			response: { status: 401, data: { message: 'Token expired' } },
		});
		request.mockRejectedValueOnce(error);
		const nm = new NetworkManager();

		await expect(nm.request({ url: '/api/v3/user', method: 'POST' })).rejects.toBe(error);
		expect(alert).toHaveBeenCalledWith('Token expired');
	});

	it('does not crash on a 401 whose body failed to parse (data is null)', async () => {
		const error = Object.assign(new Error('Unauthorized'), {
			response: { status: 401, data: null },
		});
		request.mockRejectedValueOnce(error);
		const nm = new NetworkManager();

		await expect(nm.request({ url: '/api/v3/user', method: 'POST' })).rejects.toBe(error);
		expect(alert).toHaveBeenCalledWith(undefined);
	});

	it('rejects with the raw error on a generic 500', async () => {
		const error = Object.assign(new Error('Server error'), {
			response: { status: 500, data: { message: 'Server error' } },
		});
		request.mockRejectedValueOnce(error);
		const nm = new NetworkManager();

		await expect(nm.request({ url: '/api/v3/user', method: 'POST' })).rejects.toBe(error);
		expect(alert).not.toHaveBeenCalled();
	});
});
