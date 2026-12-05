import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import mitt from 'mitt';
import CatalogueListTableRow from './CatalogueListTableRow.vue';
import TheIndex from './TheIndex.vue';
import { HTTP } from '../../../features/http-common';
import { notifyError } from '../../composable/useNotifier';

vi.mock('../../../features/http-common', () => ({ HTTP: { get: vi.fn(), post: vi.fn() } }));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: key => key }) }));
vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn() }));
let app;
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; localStorage.removeItem('grid-layout'); vi.clearAllMocks(); });

it('shows the quantity from the Catalogue cart-items binding in its product row', async () => {
	window.urlAjaxHandler = '';
	window.cartBus = mitt();
	HTTP.get.mockResolvedValue({ data: { data: [{ id: 1, code: 'PRODUCT', step: 1, is_active: true }] } });
	const host = document.createElement('div');
	app = createApp(TheIndex, {
		categories: [], 'cart-items': [{ id: 1, code: 'PRODUCT', quantity: 2 }], storeEnabled: true, showPrices: true,
	});
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	await vi.waitFor(() => expect(host.querySelector('.badge')?.textContent.trim()).toBe('2'));
});

it('hides prices in both layouts and the cart controls when the store is off', async () => {
	window.urlAjaxHandler = '';
	window.cartBus = mitt();
	HTTP.get.mockResolvedValue({ data: { data: [{ id: 1, code: 'PRODUCT', title: 'Sample product', price: '€ 40,00', is_active: true }] } });
	const host = document.createElement('div');
	app = createApp(TheIndex, { categories: [], cartItems: [], storeEnabled: false, showPrices: false });
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	await vi.waitFor(() => expect(host.querySelector('tbody').textContent).toContain('Sample product'));
	expect(host.querySelector('table').textContent).not.toContain('€ 40,00');
	expect(host.querySelector('thead').textContent).not.toContain('store.product.price');
	expect(host.querySelector('thead').textContent).not.toContain('store.items.add');
	expect(host.querySelector('tbody button')).toBeNull();

	const gridButton = Array.from(host.querySelectorAll('button')).find(button => button.textContent.includes('store.product.layout.grid'));
	gridButton.click();
	await nextTick();
	expect(gridButton.getAttribute('aria-pressed')).toBe('true');
	expect(host.querySelector('article').textContent).toContain('Sample product');
	expect(host.querySelector('article').textContent).not.toContain('€ 40,00');
});

it.each([422, 404])('retains the displayed stepper quantity after %i and accepts the next success', async status => {
	window.urlAjaxHandler = '';
	window.cartBus = mitt();
	HTTP.post.mockRejectedValueOnce({ response: { status, data: { message: 'Quantity refused' } } })
		.mockResolvedValueOnce({ data: { data: { cart_items: [{ id: 1, code: 'PRODUCT', quantity: 1 }] } } });
	const host = document.createElement('tbody');
	document.body.append(host);
	app = createApp(CatalogueListTableRow, {
		product: { id: 1, code: 'PRODUCT', step: 1, is_active: true }, storeEnabled: true, showPrices: true,
	});
	app.config.globalProperties.$t = key => key;
	app.provide('cart_items', [{ id: 1, code: 'PRODUCT', quantity: 2 }]);
	app.mount(host);

	host.querySelector('button').click();
	await new Promise(resolve => setTimeout(resolve, 0));
	await nextTick();
	expect(host.querySelector('.badge').textContent.trim()).toBe('2');
	expect(notifyError).toHaveBeenCalledWith('Quantity refused');
	expect(HTTP.post).toHaveBeenCalledWith('/api/store/cart-item-update-stepper', { id: 1, quantity: 1, action: 'decrement' });

	host.querySelector('button').click();
	await new Promise(resolve => setTimeout(resolve, 0));
	await nextTick();
	expect(host.querySelector('.badge').textContent.trim()).toBe('1');
});

it('links to variant selection instead of offering an add without a variant', () => {
	window.cartBus = mitt();
	const host = document.createElement('tbody');
	app = createApp(CatalogueListTableRow, {
		product: { id: 1, code: 'SIZES', has_variants: true, suggest_url: '/products/sizes' }, storeEnabled: true, showPrices: true,
	});
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	expect(host.querySelector('button')).toBeNull();
	const selection = host.querySelector('td:last-child a');
	expect(selection.getAttribute('href')).toBe('/products/sizes');
	expect(selection.textContent).toContain('store.product.choose_an_option');
});
