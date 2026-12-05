import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import CouponComponent from './CouponComponent.vue';
import CartResumeComponent from './CartResumeComponent.vue';
import { HTTP } from '../../../features/http-common';
import { notifyConfirm } from '../../composable/useNotifier';

vi.mock('../../../features/http-common', () => ({ HTTP: { delete: vi.fn() } }));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: key => key }) }));
vi.mock('../../composable/useNotifier', () => ({
	notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn().mockResolvedValue({ isConfirmed: true }),
}));

let app;
const mount = (component, props) => {
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(component, props);
	app.config.globalProperties.$t = key => key;
	app.mount(host);
	return host;
};
const flush = async () => {
	await new Promise(resolve => setTimeout(resolve, 0));
	await nextTick();
};

afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
	vi.restoreAllMocks();
	vi.clearAllMocks();
});

describe('cart coupon removal', () => {
	it('removes the invalid coupon from the Blade summary and reloads only after success', async () => {
		const reload = vi.spyOn(window.location, 'reload').mockImplementation(() => {});
		HTTP.delete.mockResolvedValue({ data: { status: 'OK' } });
		const host = mount(CouponComponent, { removeOnly: true });

		host.querySelector('button').click();
		await flush();

		expect(host.textContent).toContain('store.order.discount.delete');
		expect(HTTP.delete).toHaveBeenCalledWith('/api/store/coupon-remove');
		expect(reload).toHaveBeenCalledOnce();
	});

	it('keeps the summary when the server declines coupon removal', async () => {
		const reload = vi.spyOn(window.location, 'reload').mockImplementation(() => {});
		HTTP.delete.mockResolvedValue({ data: { status: 'KO' } });
		const host = mount(CouponComponent, { removeOnly: true });

		host.querySelector('button').click();
		await flush();

		expect(reload).not.toHaveBeenCalled();
	});

	it('keeps the coupon when the customer declines the removal', async () => {
		notifyConfirm.mockResolvedValueOnce({ isConfirmed: false });
		const host = mount(CouponComponent, { removeOnly: true });

		host.querySelector('button').click();
		await flush();

		expect(HTTP.delete).not.toHaveBeenCalled();
	});

	it('shows an invalid coupon with zero discount in the Vue cart and removes its row after deletion', async () => {
		window.urlAjaxHandler = '';
		const cart = {
			discount_code: 'EXPIRED', discount_label: 'EXPIRED — This code is invalid.', discount_is_valid: false,
			quote: { products: 40, discount: 0, shipping: null, payment_fee: 0, tax: 0, total: 40 },
			order_is_placeable: true,
			cart_items: [{ id: 1, label: 'Product', quantity: 1, price: 40, product: {} }],
		};
		HTTP.delete.mockResolvedValue({ data: { status: 'OK', data: { cart: { ...cart, discount_code: null, discount_label: null } } } });
		const host = mount(CartResumeComponent, { cartData: cart, cartUrl: '/cart/address' });
		expect(host.querySelector('.cart-discount').textContent).toContain('This code is invalid.');

		host.querySelector('.cart-discount button').click();
		await flush();

		expect(HTTP.delete).toHaveBeenCalledWith('/api/store/coupon-remove');
		expect(host.querySelector('.cart-discount')).toBeNull();
	});
});
