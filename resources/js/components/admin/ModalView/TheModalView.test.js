import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick } from 'vue';
import { createPinia } from 'pinia';
import TheModalView from './TheModalView.vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore';
import { adminRequest } from '../../../admin/admin-request';
import { notifyError } from '../../composable/useNotifier';

vi.mock('../../../admin/admin-request', () => ({ adminRequest: vi.fn(), confirmAdminAction: vi.fn() }));
vi.mock('../../composable/useNotifier', () => ({ notifyError: vi.fn() }));
vi.mock('../../../admin/i18n/i18n', () => ({
	default: { global: { locale: { value: 'en' }, availableLocales: ['en', 'it'] } },
}));
vi.mock('../../BaseComponent/ModalComponent.vue', () => ({
	default: defineComponent({ setup: (props, { slots }) => () => h('div', slots['modal-body']?.()) }),
}));
vi.mock('../../BaseComponent/BaseForm.vue', () => ({
	default: defineComponent({
		emits: ['submitForm'],
		setup: (props, { emit }) => () => h('button', { id: 'submit', type: 'button', onClick: () => emit('submitForm') }),
	}),
}));

let app;
let store;
const modalConfig = { section: 'custom_resources', title: 'Custom resources', model: 'Example', showSeo: false, modal: null };

beforeEach(() => {
	window._ADMIN_SERVER_PATH = '/admin';
	vi.stubGlobal('location', { reload: vi.fn() });
});

afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
	vi.clearAllMocks();
	vi.unstubAllGlobals();
});

function mountModal(props = {}) {
	const pinia = createPinia();
	document.body.innerHTML = '<div id="modal"></div>';
	app = createApp(TheModalView, { config: {}, modalConfig, ...props });
	app.use(pinia);
	app.config.globalProperties.$t = (key) => key;
	app.mount('#modal');
	store = useModalViewStore(pinia);
	store.form.item = { id: 4, title: 'Renamed' };
}

async function submit() {
	document.getElementById('submit').click();
	await vi.waitFor(() => expect(store.state.processing).toBe(false));
	await nextTick();
}

describe('TheModalView', () => {
	it('sends the section of its projection and reloads on success', async () => {
		adminRequest.mockResolvedValue({ ok: true, message: '', data: {} });
		mountModal();

		await submit();

		expect(adminRequest.mock.calls[0][0].url).toBe('/admin/api/update/Example/4?section=custom_resources');
		expect(window.location.reload).toHaveBeenCalled();
		expect(notifyError).not.toHaveBeenCalled();
	});

	it('saves an Attached Media through the record whose page it is on', async () => {
		vi.stubGlobal('_CURSECTION', 'articles');
		vi.stubGlobal('_CURMODEL', 'Article');
		adminRequest.mockResolvedValueOnce({ ok: true, message: '', data: {} });
		adminRequest.mockResolvedValueOnce({ ok: true, message: '', data: '<li><span id="box_media_4_text">Renamed</span></li>' });
		mountModal({ reloadPage: false, attachedToRecord: '7', modalConfig: { ...modalConfig, section: 'media', model: 'Media' } });
		store.form.item.collection_name = 'images';
		document.body.insertAdjacentHTML('beforeend', '<ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images"><li><span id="box_media_4_text">Old</span></li></ul>');

		await submit();

		expect(adminRequest.mock.calls[0][0].url).toBe('/admin/api/attached-media/articles/7/4');
		expect(document.getElementById('box_media_4_text').innerText).toBe('Renamed');
		expect(window.location.reload).not.toHaveBeenCalled();
	});

	it('shows a rejected validation on its fields without a notification', async () => {
		adminRequest.mockResolvedValue({ ok: false, message: 'Title is required', data: null, errors: { title: ['Title is required', 'Too short'] } });
		mountModal();

		await submit();

		expect(store.form.errors).toEqual({ title: 'Title is required' });
		expect(notifyError).not.toHaveBeenCalled();
		expect(window.location.reload).not.toHaveBeenCalled();
	});

	it.each([
		['a network failure', 'Something went wrong'],
		['a negative application response', 'Record locked'],
	])('notifies %s once and keeps the modal open', async (_label, message) => {
		adminRequest.mockResolvedValue({ ok: false, message, data: null });
		mountModal();

		await submit();

		expect(notifyError).toHaveBeenCalledTimes(1);
		expect(notifyError).toHaveBeenCalledWith(message);
		expect(store.form.errors).toEqual({});
		expect(window.location.reload).not.toHaveBeenCalled();
	});

    it('keeps profile saves separate from the list completion callback', async () => {
        const saved = vi.fn();
        const pinia = createPinia();
        document.body.innerHTML = '<div id="modal"></div>';
        app = createApp({ render: () => h('div', [
            h(TheModalView, { config: {}, modalConfig, onSaved: saved }),
            h(TheModalView, { config: {}, modalConfig: { model: 'AdminUser', section: 'adminusers' }, name: 'profile', standby: true }),
        ]) });
        app.use(pinia);
        app.config.globalProperties.$t = key => key;
        app.mount('#modal');
        store = useModalViewStore(pinia);
        store.openModal('edit', 'profile');
        store.form.item = { id: 9 };
        await nextTick();
        adminRequest.mockResolvedValueOnce({ ok: true, data: {} });

        await submit();

        expect(saved).not.toHaveBeenCalled();
        expect(adminRequest.mock.calls[0][0].url).toBe('/admin/api/update/AdminUser/9?section=adminusers');
        expect(window.location.reload).toHaveBeenCalledTimes(1);
    });

	it('renders a standby modal form only once a button opens it by name', async () => {
		mountModal({ name: 'profile', standby: true });

		expect(document.getElementById('submit')).toBeNull();

		store.openModal('create', 'profile');
		await nextTick();

		expect(document.getElementById('submit')).not.toBeNull();
	});
});
