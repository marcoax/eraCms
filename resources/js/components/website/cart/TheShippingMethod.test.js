import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick } from 'vue';
import TheShippingMethod from './TheShippingMethod.vue';

let app;
const methods = [
	{ id: 1, cart_label: 'Standard - € 7,50', unavailable: null, hasNotes: false },
	{ id: 2, cart_label: 'Courier - Free shipping', unavailable: null, hasNotes: true },
	{ id: 3, cart_label: 'Abroad', unavailable: 'Destination not served', hasNotes: false },
];
const mount = async itemId => {
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(TheShippingMethod, { shippingMethods: methods, itemId });
	app.config.globalProperties.$t = key => key;
	app.mount(host);
	await nextTick();
	return host;
};
const radio = (host, id) => host.querySelector(`input[value="${id}"]`);
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

it('shows every method with its priced label and an unavailable one disabled with its reason', async () => {
	const host = await mount(1);

	expect([...host.querySelectorAll('span.checkout-option__title')].map(label => label.textContent.trim()))
		.toEqual(['Standard - € 7,50', 'Courier - Free shipping', 'Abroad']);
	expect([1, 2, 3].map(id => radio(host, id).disabled)).toEqual([false, false, true]);
	expect(host.textContent).toContain('Destination not served');
	expect(radio(host, 1).checked).toBe(true);
});

it('does not preselect a saved method that became unavailable', async () => {
	const host = await mount(3);

	expect([1, 2, 3].some(id => radio(host, id).checked)).toBe(false);
});
