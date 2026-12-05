import { expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import mitt from 'mitt';
import ShoppingCart from './ShoppingCartComponent.vue';

it('renders the localized cart link and item count passed in storefront markup', async () => {
	vi.stubGlobal('cartBus', mitt());
	const host = document.createElement('div');
	host.innerHTML = `<shopping-cart cart-url="/en/cart" icon="fas fa-cart" :cart='{"cart_items_count":2}'></shopping-cart>`;
	const app = createApp({ components: { ShoppingCart } });
	app.mount(host);
	try {
		await nextTick();
		const link = host.querySelector('a');
		expect(link.getAttribute('href')).toBe('/en/cart');
		expect(link.querySelector('.shopping-cart-count').textContent.trim()).toBe('2');
	} finally {
		app.unmount();
		vi.unstubAllGlobals();
	}
});
