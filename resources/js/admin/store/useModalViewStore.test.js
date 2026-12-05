import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { adminRequest } from '../admin-request';

vi.mock('../admin-request', () => ({ adminRequest: vi.fn(async () => ({ ok: true, message: '', data: {} })) }));
vi.mock('../i18n/i18n', () => ({
	default: {
		global: {
			locale: { value: 'en' },
			availableLocales: ['en', 'it'],
		},
	},
}));

import { useModalViewStore } from './useModalViewStore';

describe('useModalViewStore', () => {
	beforeEach(() => {
		setActivePinia(createPinia());
		window._ADMIN_SERVER_PATH = '/admin';
	});
	afterEach(() => {
		vi.clearAllMocks();
	});

	it.each(['create', 'edit', 'copy'])('discards previous upload URLs when opening a new %s modal', (mode) => {
		const store = useModalViewStore();
		store.form.uploadedFileUrls['photo.png'] = '/media/images/previous/photo.png';

		store.openModal(mode);

		expect(store.form.uploadedFileUrls).toEqual({});
	});

	it('submits the filename without the upload preview URLs, leaving failures to the modal', async () => {
		const store = useModalViewStore();
		store.state.model = 'Social';
		store.state.section = 'socials';
		store.form.item = { image: 'photo.png' };
		store.form.uploadedFileUrls['photo.png'] = '/media/images/new-folder/photo.png';

		await store.sendData();

		expect(adminRequest).toHaveBeenCalledWith({ method: 'POST', url: '/admin/api/create/Social?section=socials', data: { image: 'photo.png' }, notifyError: false });
		expect(store.state.processing).toBe(false);
	});

	it('names the targeted section on every quick-edit endpoint', async () => {
		const store = useModalViewStore();
		store.state.model = 'Example';
		store.state.section = 'custom_resources';

		await store.openRecord('edit', 3);
		await store.openRecord('copy', 3);
		store.form.item = { id: 3 };
		await store.sendData();

		expect(adminRequest.mock.calls.map(([action]) => action.url)).toEqual([
			'/admin/api/edit/Example/3?section=custom_resources',
			'/admin/api/duplicate/Example/3?section=custom_resources',
			'/admin/api/update/Example/3?section=custom_resources',
		]);
        expect(adminRequest.mock.calls.map(([action]) => action.method)).toEqual(['GET', 'POST', 'POST']);
	});

	it('opens a loaded record with its empty wysiwyg fields as strings', async () => {
		const store = useModalViewStore();
		store.state.config = { body: { cssClass: 'wysiwyg' } };
		store.state.availableLocales = ['en', 'it'];
		adminRequest.mockResolvedValueOnce({ ok: true, message: '', data: { id: 3, body: null, body_en: 'Hi', body_it: null } });

		await store.openRecord('copy', 3);

		expect(store.form.item).toEqual({ id: 3, body: '', body_en: 'Hi', body_it: '' });
		expect(store.state).toMatchObject({ open: true, mode: 'copy', processing: false });
	});

	it.each(['edit', 'copy'])('keeps the modal closed when %s is refused', async (mode) => {
		const store = useModalViewStore();
		adminRequest.mockResolvedValueOnce({ ok: false, message: 'Not found', errors: {} });

		await store.openRecord(mode, 3);

		expect(store.state).toMatchObject({ open: false, processing: false });
	});

	it('opens a record in the named standby modal and returns to the page modal for the buttons naming none', async () => {
		const store = useModalViewStore();
		const configure = (model, section) => () => Object.assign(store.state, { model, section });
		store.registerModal('page', configure('Social', 'socials'));
		store.registerModal('profile', configure('AdminUser', 'adminusers'), true);

		expect(store.state).toMatchObject({ owner: 'page', section: 'socials' });

		await store.openRecord('edit', 7, 'profile');
		expect(store.state).toMatchObject({ owner: 'profile', open: true });

		await store.openRecord('edit', 3);
		store.openModal('create');

		expect(store.state).toMatchObject({ owner: 'page', mode: 'create' });
		expect(adminRequest.mock.calls.map(([action]) => action.url)).toEqual([
			'/admin/api/edit/AdminUser/7?section=adminusers',
			'/admin/api/edit/Social/3?section=socials',
		]);
	});

    it.each(['unmount', 'profile'])('ignores a record load after its owner changes by %s', async (change) => {
        const store = useModalViewStore();
        const configure = (model, section) => () => Object.assign(store.state, { model, section });
        store.registerModal('page', configure('HpSlider', 'hpsliders'));
        store.registerModal('profile', configure('AdminUser', 'adminusers'), true);
        let finish;
        adminRequest.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        const opening = store.openRecord('edit', 7);
        if (change === 'unmount') { store.unregisterModal('page'); }
        else { store.openModal('create', 'profile'); }
        finish({ ok: true, data: { id: 7, title: 'Stale slider' } });
        await opening;
        expect(store.state.owner).toBe(change === 'unmount' ? '' : 'profile');
        expect(store.state.open).toBe(change === 'profile');
        expect(store.form.item.title).not.toBe('Stale slider');
        expect(store.state.processing).toBe(false);
    });

	it('initializes multiple relations as arrays when opening the create modal', () => {
		const store = useModalViewStore();
		store.state.config = {
			role: {
				type: 'relation',
				multiple: 1,
				default_value: '',
			},
		};

		store.openModal('create');

		expect(store.form.item.role).toEqual([]);
	});
});
