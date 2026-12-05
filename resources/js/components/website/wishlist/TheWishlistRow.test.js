import { afterEach, expect, it, vi } from 'vitest';
import { createApp } from 'vue';
import TheWishlistRow from './TheWishlistRow.vue';

vi.mock('../../../features/http-common', () => ({ HTTP: { post: vi.fn() } }));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: key => key }) }));
vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn() }));
let app;
afterEach(() => { app?.unmount(); });

const mountRow = item => {
	const host = document.createElement('tbody');
	app = createApp(TheWishlistRow, { item: { id: 1, product_code: 'SIZES', quantity: 1, product: { is_active: 1 }, ...item } });
	app.config.globalProperties.$t = key => key;
	app.mount(host);

	return host;
};

const cartButton = host => Array.from(host.querySelectorAll('button'))
	.find(button => button.textContent.trim() === 'store.wishlist.add');

it('links an entry that still needs a variant to its choice instead of adding it to the cart', () => {
	const host = mountRow({ variant_choice_url: '/products/sizes' });

	expect(cartButton(host)).toBeUndefined();
	const choice = host.querySelector('a');
	expect(choice.getAttribute('href')).toBe('/products/sizes');
	expect(choice.textContent).toContain('store.product.choose_an_option');
});

it('offers the cart for an entry that needs no variant choice', () => {
	const host = mountRow({ variant_choice_url: null });

	expect(cartButton(host)).toBeDefined();
});

it('shows the saved code and an unavailable label for a removed product', () => {
	const host = mountRow({ product_code: 'REMOVED-PRODUCT', product: null, label: null, price: null });

	expect(host.textContent).toContain('REMOVED-PRODUCT');
	expect(host.textContent).toContain('store.wishlist.unavailable');
	expect(cartButton(host)).toBeUndefined();
});
