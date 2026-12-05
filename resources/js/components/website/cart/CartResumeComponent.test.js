import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import CartResumeComponent from './CartResumeComponent.vue';
import { HTTP } from '../../../features/http-common';
import { notifyError } from '../../composable/useNotifier';

vi.mock('../../../features/http-common', () => ({ HTTP: { post: vi.fn() } }));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: key => key }) }));
vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

let app;
const cart = (quantity = 2) => ({
	cart_items: [{ id: 1, label: 'Product', quantity, price: 10, full_total: quantity * 10, total: quantity * 10, product: { min_quantity: 1, max_quantity: 20, quantity_step: 1 } }],
	quote: { products: quantity * 10, discount: 0, shipping: null, payment_fee: 0, tax: 0, total: quantity * 10 },
});
const mount = (data = cart()) => {
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(CartResumeComponent, { cartData: data, cartUrl: '/cart' });
	app.config.globalProperties.$t = key => key;
	app.mount(host);
	return host;
};
const change = async (host, quantity, row = 0) => {
	const input = host.querySelectorAll('input[type=number]')[row];
	input.value = quantity;
	input.dispatchEvent(new Event('input'));
	input.dispatchEvent(new Event('change'));
	await nextTick();
};
const flush = async () => { await vi.advanceTimersByTimeAsync(0); await nextTick(); };
const refused = status => ({ response: { status, data: { message: 'Quantity refused' } } });
const response = quantity => ({ data: { data: { cart: cart(quantity) } } });
const deferred = () => {
	let resolve, reject;
	const promise = new Promise((yes, no) => { resolve = yes; reject = no; });
	return { promise, resolve, reject };
};
beforeEach(() => { vi.useFakeTimers(); window.urlAjaxHandler = ''; window._LANG = 'en'; });
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; vi.useRealTimers(); vi.clearAllMocks(); });

it.each([422, 404, 419, 500])('restores confirmed quantity, input and totals after %i and reports the error', async status => {
	HTTP.post.mockRejectedValue(refused(status));
	const host = mount();
	await change(host, 3);
	await change(host, 4);
	await vi.advanceTimersByTimeAsync(300);

	expect(host.querySelector('input[type=number]').value).toBe('2');
	expect(host.querySelector('.cart-item .label').textContent.trim()).toBe('2 store.cart.number_of_items');
	expect(host.querySelector('.product-price-total > span').textContent).toBe('€20.00');
	expect(host.querySelector('.cart-total .value').textContent).toBe('€20.00');
	expect(notifyError).toHaveBeenCalledWith('Quantity refused');
	expect(HTTP.post).toHaveBeenCalledTimes(1);
});

it('keeps a newer debounced edit visible and rolls it back to the preceding server success', async () => {
	const first = deferred();
	HTTP.post.mockReturnValueOnce(first.promise).mockRejectedValueOnce(refused(422));
	const host = mount();
	await change(host, 3);
	await vi.advanceTimersByTimeAsync(300);
	await change(host, 4);
	first.resolve(response(3));
	await flush();
	expect(host.querySelector('input[type=number]').value).toBe('4');
	await vi.advanceTimersByTimeAsync(300);
	expect(host.querySelector('input[type=number]').value).toBe('3');
	expect(host.querySelector('.cart-total .value').textContent).toBe('€30.00');
});

it.each(['resolve', 'reject'])('does not let an older request %s overwrite a newer success', async outcome => {
	const first = deferred();
	const second = deferred();
	HTTP.post.mockReturnValueOnce(first.promise).mockReturnValueOnce(second.promise);
	const host = mount();
	await change(host, 3);
	await vi.advanceTimersByTimeAsync(300);
	await change(host, 4);
	await vi.advanceTimersByTimeAsync(300);
	second.resolve(response(4));
	await flush();
	first[outcome](outcome === 'resolve' ? response(3) : refused(404));
	await flush();

	expect(host.querySelector('input[type=number]').value).toBe('4');
	expect(host.querySelector('.cart-item .label').textContent.trim()).toBe('4 store.cart.number_of_items');
	expect(host.querySelector('.cart-total .value').textContent).toBe('€40.00');
	if (outcome === 'reject') expect(notifyError).toHaveBeenCalledWith('Quantity refused');
});

it('keeps another row pending when a full cart response arrives and restores that row on refusal', async () => {
	const initial = cart();
	initial.cart_items.push({ ...initial.cart_items[0], id: 2, label: 'Second product' });
	const success = cart(3);
	success.cart_items.push({ ...initial.cart_items[1] });
	success.quote.products = success.quote.total = 50;
	const first = deferred();
	HTTP.post.mockReturnValueOnce(first.promise).mockRejectedValueOnce(refused(422));
	const host = mount(initial);
	await change(host, 3);
	await vi.advanceTimersByTimeAsync(300);
	await change(host, 5, 1);
	first.resolve({ data: { data: { cart: success } } });
	await flush();
	expect([...host.querySelectorAll('input[type=number]')].map(input => input.value)).toEqual(['3', '5']);
	await vi.advanceTimersByTimeAsync(300);
	expect([...host.querySelectorAll('input[type=number]')].map(input => input.value)).toEqual(['3', '2']);
	expect(host.querySelector('.cart-item .label').textContent.trim()).toBe('5 store.cart.number_of_items');
	expect(host.querySelector('.cart-total .value').textContent).toBe('€50.00');
});

it('shows a discounted line with its rule label, the full total struck through and the discounted total', () => {
	const discounted = cart(5);
	Object.assign(discounted.cart_items[0], { reduction_amount: 11, reduction_label: '−22%', total: 39 });

	const total = mount(discounted).querySelector('.product-price-total > span');

	expect(total.querySelector('.line-total__label').textContent).toBe('−22%');
	expect(total.querySelector('s').textContent).toBe('€50.00');
	expect(total.querySelector('.line-total__total').textContent).toBe('€39.00');
});

it('keeps the server totals of a discounted line while its quantity edit is pending', async () => {
	HTTP.post.mockReturnValue(new Promise(() => {}));
	const discounted = cart(5);
	Object.assign(discounted.cart_items[0], { reduction_amount: 11, reduction_label: '−22%', total: 39 });
	const host = mount(discounted);

	await change(host, 6);
	const total = host.querySelector('.product-price-total > span');

	expect(total.querySelector('s').textContent).toBe('€50.00');
	expect(total.querySelector('.line-total__total').textContent).toBe('€39.00');
});
