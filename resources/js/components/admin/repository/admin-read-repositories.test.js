import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import useAttributeApi from './AttributeRepository';
import useDashboardApi from './DashboardRepository';
import useProductVariantApi from './ProductVariantRepository';
import { notifyError } from '../../composable/useNotifier';

vi.mock('../../composable/useNotifier', () => ({ notifyError: vi.fn() }));

beforeEach(() => {
    vi.clearAllMocks();
    vi.stubGlobal('fetch', vi.fn());
    window._ADMIN_SERVER_PATH = '/admin';
});
afterEach(() => {
    vi.unstubAllGlobals();
    delete window._ADMIN_SERVER_PATH;
});

describe.each([
    { name: 'attribute groups', useApi: useAttributeApi, path: '/admin/api/advanced-product/attribute_group' },
    { name: 'dashboard', useApi: useDashboardApi, path: '/admin/api/dashboard' },
])('$name admin request', ({ useApi, path }) => {
    it('ends loading with the returned items after success', async () => {
        const items = [{ id: 7, title: 'Products', section: 'Store' }];
        let resolve;
        fetch.mockReturnValue(new Promise(done => { resolve = done; }));
        const api = useApi();
        expect(api.loading.value).toBe(true);

        resolve(new Response(JSON.stringify({ data: items })));
        await vi.waitFor(() => expect(api.loading.value).toBe(false));

        expect(api.items.value).toEqual(items);
        expect(api.error.value).toBeNull();
        expect(fetch).toHaveBeenCalledWith(path, expect.objectContaining({ headers: expect.objectContaining({ 'X-Requested-With': 'XMLHttpRequest' }) }));
    });

    it('ends loading without applying data from a rejected response', async () => {
        fetch.mockResolvedValue(new Response(JSON.stringify({ status: 'KO', msg: 'Unavailable', data: [{ id: 99 }] })));

        const api = useApi();
        await vi.waitFor(() => expect(api.loading.value).toBe(false));

        expect(api.items.value).toEqual([]);
        expect(api.error.value).toBe('Unavailable');
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('Unavailable');
    });
});

it('ends variant loading after a malformed refresh, keeps the last list, then recovers', async () => {
    const variants = [{ id: 7, combination: 'Red' }];
    fetch.mockResolvedValueOnce(new Response(JSON.stringify({ data: variants })))
        .mockResolvedValueOnce(new Response('<html>Login</html>'))
        .mockResolvedValueOnce(new Response(JSON.stringify({ data: [] })));
    const api = useProductVariantApi(42);
    await vi.waitFor(() => expect(api.loading.value).toBe(false));

    const failed = api.fetchVariants({ product_id: 42 });
    expect(api.loading.value).toBe(true);
    await failed;

    expect(api.loading.value).toBe(false);
    expect(api.items.value).toEqual(variants);
    expect(api.error.value).toBeTruthy();
    expect(notifyError).not.toHaveBeenCalled(); // The variant list owns the visible error.
    expect(fetch).toHaveBeenCalledWith('/admin/api/advanced-product/product/42/variant?product_id=42', expect.any(Object));

    await api.fetchVariants({ product_id: 42 });
    expect(api.items.value).toEqual([]);
    expect(api.error.value).toBeNull();
    expect(api.loading.value).toBe(false);
});
