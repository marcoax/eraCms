import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp } from 'vue';
import { createI18n } from 'vue-i18n';

import { HTTP } from '../../../features/http-common';
import { notify, notifyError } from '../../composable/useNotifier';
import store from '../product/support/store';
import WishlistAddButton from './WishlistAddButton.vue';

vi.mock('../../../features/http-common', () => ({ HTTP: { post: vi.fn() } }));
vi.mock('../../composable/useNotifier', () => ({
	notify: vi.fn(),
	notifyError: vi.fn(),
	notifyConfirm: vi.fn(),
}));

let app;
let host;

beforeEach(() => {
	window.urlAjaxHandler = '/en';
	store.setters.init({ code: 'PACK-1' });
	host = document.createElement('div');
	app = createApp(WishlistAddButton);
	app.use(createI18n({
		legacy: false,
		locale: 'en',
		messages: {
			en: { store: { wishlist: {
				add_to_wishlist: 'Add to wishlist',
				sign_in_required: 'Sign in to add this item to your wishlist.',
			} } },
		},
	}));
	app.mount(host);
});

afterEach(() => {
	app.unmount();
	vi.resetAllMocks();
});

it('sends the displayed product to the wishlist endpoint and shows the success message', async () => {
	HTTP.post.mockResolvedValueOnce({ data: { message: 'Item added to wishlist' } });

	host.querySelector('button').click();

	expect(HTTP.post).toHaveBeenCalledWith('/en/api/wishlist/add_item', expect.objectContaining({
		product_code: 'PACK-1',
		quantity: 1,
	}));
	await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Item added to wishlist'));
});

it('shows a sign-in notice when an unauthenticated visitor clicks the wishlist button', async () => {
	HTTP.post.mockRejectedValueOnce({ response: { status: 401, data: { message: 'Unauthenticated.' } } });

	host.querySelector('button').click();

	await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Sign in to add this item to your wishlist.'));
});
