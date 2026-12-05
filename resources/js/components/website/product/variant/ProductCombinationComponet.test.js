import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick } from 'vue';
import mitt from 'mitt';
import productStore from '../support/store';
import ProductCombinationComponent from './ProductCombinationComponet.vue';

let app;
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

it('shows the selected swatch in its group header and selects the matching variant', async () => {
	window.cartBus = mitt();
	productStore.setters.init({
		id: 1,
		price: 10,
		combinations: {
			groups: [
				{ id: 1, label: 'Theme', type: 'color', attributes: [{ id: 1, label: 'Light', color: '#ffffff' }, { id: 2, label: 'Dark', color: '#000000' }] },
				{ id: 2, label: 'Support', type: 'dropdown', attributes: [{ id: 3, label: 'No support' }, { id: 4, label: '12 months' }] },
			],
			variants: [
				{ id: 1, combination_path: '1_3', is_default: 1, price: 10 },
				{ id: 4, combination_path: '2_4', is_default: 0, price: 30 },
			],
		},
	});
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(ProductCombinationComponent);
	app.provide('store', productStore);
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	const labels = () => [...host.querySelectorAll('.product-combinations-label')].map(label => label.textContent.trim());
	expect(labels()).toEqual(['Theme · Light', 'Support']);

	host.querySelector('[aria-label="Dark"]').click();
	const support = host.querySelector('select');
	support.value = '4';
	support.dispatchEvent(new Event('change'));
	await nextTick();

	expect(labels()).toEqual(['Theme · Dark', 'Support']);
	expect(productStore.getters.getVariantId()).toBe(4);
});
