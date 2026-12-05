import { afterEach, beforeEach, expect, it } from 'vitest';
import { createApp, h, nextTick, reactive } from 'vue';
import mitt from 'mitt';
import ProductVariantListItem from './ProductVariantListItem.vue';

let app;
beforeEach(() => { window.emitterHub = mitt(); });
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

function mount(state, rowProps = {}) {
	const form = document.createElement('form');
	const host = document.createElement('table');
	form.append(host);
	document.body.append(form);
	app = createApp({
		render: () => h('tbody', state.variants.map(variant => h(ProductVariantListItem, { key: variant.id, variant, ...rowProps }))),
	});
	app.config.globalProperties.$t = key => key;
	app.mount(host);
	return host;
}

const field = (host, id, name) => host.querySelector(`input[name="variant[${id}][${name}]"]`);

it('moves the default flag between rows without mutating the variant props', async () => {
	const variants = [
		{ id: 1, combination: 'Red', price: 10, quantity: 2, is_default: 1 },
		{ id: 2, combination: 'Blue', price: 12, quantity: 5, is_default: 0 },
	];
	const host = mount(reactive({ variants }));
	await nextTick();
	await nextTick();

	const blueDefault = host.querySelector('#checkbox-variant\\[2\\]\\[is_default\\]');
	blueDefault.checked = true;
	blueDefault.dispatchEvent(new Event('change'));
	await nextTick();

	expect(field(host, 1, 'is_default').value).toBe('0');
	expect(field(host, 2, 'is_default').value).toBe('1');
	expect(variants.map(variant => variant.is_default)).toEqual([1, 0]);

	field(host, 2, 'price').value = '15';
	field(host, 2, 'price').dispatchEvent(new Event('input'));
	await nextTick();
	expect(field(host, 2, 'price').value).toBe('15');
	expect(variants[1].price).toBe(12);
});

it('shows the server values again when the list reloads its variants', async () => {
	const state = reactive({ variants: [{ id: 1, combination: 'Red', price: 10, quantity: 2, is_default: 0 }] });
	const host = mount(state);
	await nextTick();
	field(host, 1, 'price').value = '99';
	field(host, 1, 'price').dispatchEvent(new Event('input'));

	state.variants = [{ id: 1, combination: 'Red', price: 11, quantity: 3, is_default: 1 }];
	await nextTick();

	expect(field(host, 1, 'price').value).toBe('11');
	expect(field(host, 1, 'quantity').value).toBe('3');
	expect(field(host, 1, 'is_default').value).toBe('1');
});

/** What the product form posts for a field: PHP keeps the last of the same-named values. */
const posted = (host, id, name) => new FormData(host.closest('form')).getAll(`variant[${id}][${name}]`).at(-1);

it('posts the code and the active state of each row, 0 once switched off', async () => {
	const host = mount(reactive({ variants: [
		{ id: 1, combination: 'Red', code: 'RED', price: 10, quantity: 2, is_active: 1, is_default: 1 },
		{ id: 2, combination: 'Blue', code: null, price: 12, quantity: 5, is_active: 0, is_default: 0 },
	] }));
	await nextTick();

	expect(posted(host, 1, 'code')).toBe('RED');
	expect(posted(host, 2, 'code')).toBe('');
	expect(posted(host, 1, 'is_active')).toBe('1');
	expect(posted(host, 2, 'is_active')).toBe('0');

	const redActive = host.querySelector('input[role="switch"][name="variant[1][is_active]"]');
	redActive.click();
	field(host, 2, 'code').value = 'BLUE';
	field(host, 2, 'code').dispatchEvent(new Event('input'));
	await nextTick();

	expect(posted(host, 1, 'is_active')).toBe('0');
	expect(posted(host, 2, 'code')).toBe('BLUE');
	expect(posted(host, 1, 'is_default')).toBe('1');
});

it('keeps the submitted values of a failed save and shows the code error on its row', async () => {
	const host = mount(reactive({ variants: [
		{ id: 1, combination: 'Red', code: 'RED', price: 10, quantity: 2, is_active: 1, is_default: 1 },
		{ id: 2, combination: 'Blue', code: 'BLUE', price: 12, quantity: 5, is_active: 1, is_default: 0 },
	] }), {
		fieldErrors: { 'variant.2.code': ['codice della combinazione è stato già utilizzato.'] },
		submitted: { 2: { code: 'RED', price: '13', quantity: '5', is_active: '0', is_default: '0' } },
	});
	await nextTick();

	const blueCode = field(host, 2, 'code');
	expect(blueCode.value).toBe('RED');
	expect(posted(host, 2, 'is_active')).toBe('0');
	expect(posted(host, 2, 'is_default')).toBe('0');
	expect(blueCode.getAttribute('aria-invalid')).toBe('true');
	expect(document.getElementById(blueCode.getAttribute('aria-describedby')).textContent.trim())
		.toBe('codice della combinazione è stato già utilizzato.');
	expect(field(host, 1, 'code').hasAttribute('aria-invalid')).toBe(false);
});
