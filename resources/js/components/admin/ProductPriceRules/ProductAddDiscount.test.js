import { afterEach, expect, it, vi } from 'vitest';
import { createApp, h, nextTick } from 'vue';
import ProductAddDiscount from './ProductAddDiscount.vue';
import { stateProductDiscount } from '../composable/useProductDiscountStore';

vi.mock('../../composable/useNotifier', () => ({ apiNotifier: vi.fn(), notifyError: vi.fn() }));

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    stateProductDiscount.items = {};
    delete window._ADMIN_SERVER_PATH;
    vi.clearAllMocks();
    vi.unstubAllGlobals();
});

it('adds a quantity rule and a 3x2 through the same controls without submitting the product form', async () => {
    window._ADMIN_SERVER_PATH = '/admin';
    stateProductDiscount.items = [];
    vi.stubGlobal('fetch', vi.fn().mockImplementation(async () => new Response(JSON.stringify({ data: { id: 1 }, message: 'Saved' }))));
    document.body.innerHTML = '<form><div id="host"></div></form>';
    const submit = vi.fn(event => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);
    app = createApp({ render: () => h(ProductAddDiscount, { code: 'SKU-42' }) });
    app.config.globalProperties.$t = key => key;
    app.provide('rules', [{ id: 'quantity', title: 'Quantity' }, { id: '3x2', title: '3x2' }]);
    app.mount('#host');
    await nextTick();

    const inputFor = label => {
        const element = [...document.querySelectorAll('label')].find(item => item.textContent.trim() === label);
        return document.getElementById(element.htmlFor);
    };
    const amount = inputFor('product_rules.amount');
    amount.value = '10';
    amount.dispatchEvent(new Event('input'));
    const from = inputFor('product_rules.from_quantity');
    from.value = '2';
    from.dispatchEvent(new Event('input'));
    const to = inputFor('product_rules.to_quantity');
    to.value = '5';
    to.dispatchEvent(new Event('input'));
    await nextTick();
    document.querySelector('button').click();
    await vi.waitFor(() => expect(stateProductDiscount.items).toHaveLength(1));

    expect(fetch).toHaveBeenCalledWith('/admin/api/product-discount/create', expect.objectContaining({ method: 'POST', body: JSON.stringify({
        code: 'SKU-42', type: 'quantity', amount: 10, from_quantity: '2', to_quantity: '5', is_active: true
    }) }));
    expect(submit).not.toHaveBeenCalled();

    const select = inputFor('product_rules.rules');
    select.value = '3x2';
    select.dispatchEvent(new Event('change'));
    await nextTick();
    expect(document.querySelectorAll('input[type="number"], input[type="text"]')).toHaveLength(0);
    document.querySelector('button').click();
    await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
    expect(JSON.parse(fetch.mock.calls[1][1].body).type).toBe('3x2');
    await vi.waitFor(() => expect(stateProductDiscount.items).toHaveLength(2));
    expect(submit).not.toHaveBeenCalled();
});
