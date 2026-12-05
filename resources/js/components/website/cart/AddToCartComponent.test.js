import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import mitt from 'mitt';
import { HTTP } from '../../../features/http-common';
import _ from 'lodash';
import ProductDisplay from '../product/ProductDisplay.vue';
import productStore from '../product/support/store';
import AddToCartComponent from './AddToCartComponent.vue';

vi.mock('../../../features/http-common', () => ({ HTTP: { post: vi.fn() } }));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: key => key }) }));
vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn() }));
let app;
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

it('shows the added line at its discounted total from the server', async () => {
	window.urlAjaxHandler = '';
	window._LANG = 'en';
	window.cartBus = mitt();
	window._ = _;
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(AddToCartComponent, { product: { id: 7 } });
	app.provide('store', { getters: { getVariantId: () => null, validateAddProductToCard: () => true } });
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	HTTP.post.mockResolvedValueOnce({ data: { data: {
		cart_count: 1,
		cart_items: [{ id: 1, product_id: 7, product_variant_id: null, quantity: 10, price: 10, full_total: 100, total: 78, reduction_label: '−22%' }],
	}} });
	host.querySelector('.product-page-add-button').click();
	await vi.waitFor(() => expect(document.querySelector('.line-total--discounted')).not.toBeNull());
	await nextTick();

	const total = document.querySelector('.shopping-cart-item-body-preview .line-total--discounted');
	expect(total.querySelector('.line-total__label').textContent).toBe('−22%');
	expect(total.querySelector('s').textContent).toBe('€100.00');
	expect(total.querySelector('.line-total__total').textContent).toBe('€78.00');
});

it('uses the product limit without variants and the selected variant limits on input and add', async () => {
	window.urlAjaxHandler = '';
	window._LANG = 'en';
	window.cartBus = mitt();
	window._ = _;
	window.StoreConfig = { wishlist: false };
	const product = {
		id: 2, code: 'PRDB', price: 10, min_quantity: 1, max_quantity: 100, quantity_step: 1,
		combinations: { groups: [], variants: [] },
	};
	const host = document.createElement('div');
	const mountProduct = () => {
		app = createApp(ProductDisplay, { product, storeEnabled: true });
		app.provide('store', productStore);
		app.config.globalProperties.$t = key => key;
		app.mount(host);
	};
	mountProduct();
	expect(host.querySelector('input').max).toBe('100');
	app.unmount();

	const variant = { ...product, id: 11, is_orderable: true, combination_path: 'a', max_quantity: 90 };
	product.combinations = {
		groups: [{}, {}, {}],
		variants: [variant, { ...variant, id: 12, combination_path: 'b', min_quantity: 3, max_quantity: 10, quantity_step: 6 }],
	};
	mountProduct();
	const input = host.querySelector('input');
	const enterQuantity = async value => {
		input.value = String(value);
		input.dispatchEvent(new Event('input'));
		input.dispatchEvent(new Event('change'));
		await nextTick();
	};
	expect(input.max).toBe('90');
	await enterQuantity(91);
	expect(input.value).toBe('90');
	input.nextElementSibling.click();
	await nextTick();
	expect(input.value).toBe('90');
	HTTP.post.mockResolvedValueOnce({ data: { data: { cart_items: [{ product_variant_id: 11, quantity: 90 }] } } });
	host.querySelector('.product-page-add-button').click();
	expect(HTTP.post).toHaveBeenCalledWith('/api/store/cart-item-add', expect.objectContaining({ product_variant_id: 11, quantity: 90 }));

	const choices = [...host.querySelectorAll('button.product-variant')];
	expect(choices.map(choice => choice.getAttribute('aria-pressed'))).toEqual(['true', 'false']);
	choices[1].click();
	await nextTick();
	expect(choices.map(choice => choice.getAttribute('aria-pressed'))).toEqual(['false', 'true']);
	expect([input.min, input.max, input.step, input.value]).toEqual(['3', '10', '6', '3']);
	await enterQuantity(9);
	expect(input.value).toBe('10');
	await enterQuantity(2);
	expect(input.value).toBe('3');
	HTTP.post.mockResolvedValueOnce({ data: { data: { cart_items: [{ product_variant_id: 12, quantity: 3 }] } } });
	host.querySelector('.product-page-add-button').click();
	expect(HTTP.post).toHaveBeenLastCalledWith('/api/store/cart-item-add', expect.objectContaining({ product_variant_id: 12, quantity: 3 }));
});

it.each([
	['an unavailable active variant', [{ id: 11, price: 1.23, is_orderable: false, combination_path: 'a', quantity: 100, available_for_order: 1 }]],
	['no active variants', []],
])('blocks adding a product with %s', (_description, variants) => {
	window.cartBus = mitt();
	window.StoreConfig = { wishlist: false };
	HTTP.post.mockClear();
	const host = document.createElement('div');
	const product = { id: 3, code: 'PRODUCT', price: 10, combinations: { groups: [], variants, has_variants: true } };
	app = createApp(ProductDisplay, { product, storeEnabled: true });
	app.provide('store', productStore);
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	const add = host.querySelector('.product-page-add-button');
	expect(add).toBeInstanceOf(HTMLButtonElement);
	expect(add.disabled).toBe(true);
	expect(host.textContent).toContain('store.alerts.variant_unavailable');
	expect(host.querySelector('.product-page-price-final')?.textContent).toBe(variants.length ? '€1.23' : undefined);
	add.click();
	expect(HTTP.post).not.toHaveBeenCalled();
});

it('offers no purchase and needs no store config when the store is off', () => {
	window.cartBus = mitt();
	delete window.StoreConfig;
	const errors = [];
	const host = document.createElement('div');
	app = createApp(ProductDisplay, { product: { id: 3, code: 'PRDC', combinations: { groups: [], variants: [] } } });
	app.provide('store', productStore);
	app.config.globalProperties.$t = key => key;
	app.config.errorHandler = error => errors.push(error);
	app.mount(host);

	expect(host.querySelector('.product-page-add-to-card')).toBeNull();
	expect(errors).toEqual([]);
});

it('names the variant dropdown and quantity control with the visible group and localized quantity labels', () => {
	window.cartBus = mitt();
	window._ = _;
	window._LANG = 'en';
	window.StoreConfig = { wishlist: false };
	const host = document.createElement('div');
	const product = {
		id: 3, code: 'PRODUCT', price: 10,
		combinations: {
			groups: [{ id: 4, type: 'dropdown', label: 'Material', attributes: [{ id: 21, label: 'Cotton' }] }],
			variants: [{ id: 11, price: 10, is_orderable: true, combination_path: '21' }],
		},
	};
	app = createApp(ProductDisplay, { product, storeEnabled: true });
	app.provide('store', productStore);
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	const select = host.querySelector('select');
	const labelId = select.getAttribute('aria-labelledby');
	expect(host.querySelector(`#${labelId}`).textContent.trim()).toBe('Material');
	expect(select.value).toBe('21');
	expect(host.querySelector('input[type="number"]').getAttribute('aria-label')).toBe('store.cart.table.quantity');
});
