import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import { createPinia } from 'pinia';
import { createI18n } from 'vue-i18n';
import TheModalView from './TheModalView.vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore';
import { adminRequest } from '../../../admin/admin-request';
import en from '../../../admin/lang/en.json';

vi.mock('../../../admin/admin-request', () => ({ adminRequest: vi.fn(), confirmAdminAction: vi.fn() }));
vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));
vi.mock('../../../admin/i18n/i18n', () => ({
    default: { global: { locale: { value: 'en' }, availableLocales: ['en'] } },
}));

let app;
let host;
let store;
const button = text => [...host.querySelectorAll('button')].find(element => element.textContent.trim() === text);
const tabs = () => [...host.querySelectorAll('[role="tab"]')].map(tab => tab.textContent.trim());
/** Presses a tab the way a click does: reka selects on mousedown. */
const pressTab = (title) => {
    const tab = [...host.querySelectorAll('[role="tab"]')].find(element => element.textContent.trim() === title);
    tab.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    tab.click();
};

beforeEach(() => {
    adminRequest.mockReset();
    adminRequest.mockResolvedValue({ ok: true, data: { canCreate: true, tokens: [] } });
});

afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

/**
 * Mounted as resources/views/admin/master.blade.php mounts the profile modal: the adminusers projection, its API tokens tab included.
 * `tokenField` overrides the token field spec, as the server sends it to another operator.
 */
function mountProfile(tokenField = {}) {
    const pinia = createPinia();
    host = document.createElement('div');
    document.body.append(host);
    const urls = { index: '/tokens/__adminUser__', store: '/tokens/__adminUser__', destroy: '/tokens/__adminUser__/__token__', destroyAll: '/tokens/__adminUser__' };
    const props = {
        name: 'profile', standby: true,
        config: {
            first_name: { type: 'text', label: 'First name' },
            api_tokens: { type: 'vue_component', componentName: 'admin-api-tokens', componentData: { ownerId: null, urls }, label: 'API tokens', context: 'api_tokens', saved_record_only: true, ...tokenField },
        },
        modalConfig: { model: 'AdminUser', section: 'adminusers', showSeo: false, tabs: [{ context: 'api_tokens', title: 'API tokens', icon: 'key' }] },
    };
    app = createApp(TheModalView, props);
    app.use(pinia);
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount(host);
    store = useModalViewStore(pinia);
}

async function openRecord(id = 7) {
    store.form.item = { id };
    store.openModal('edit', 'profile');
    await nextTick();
}

async function openProfile() {
    mountProfile();
    await openRecord();
    pressTab('API tokens');
    await vi.waitFor(() => expect(button('Generate token')).toBeDefined());
    expect(adminRequest.mock.calls[0][0].url).toBe('/tokens/7');
}

it('shows the tokens in their own tab, next to Content, without repeating its title as label', async () => {
    mountProfile();
    await openRecord();

    expect(tabs()).toEqual(['Content', 'API tokens']);
    expect(host.textContent).toContain('First name');
    expect(button('Generate token')).toBeUndefined();

    pressTab('API tokens');
    await vi.waitFor(() => expect(button('Generate token')).toBeDefined());
    expect(host.textContent).not.toContain('First name');
    expect(host.querySelector('form label')).toBeNull();
});

it('hides the token tab on a record without an id, and shows it again when the modal reopens on one', async () => {
    mountProfile();
    await openRecord();
    pressTab('API tokens');
    await nextTick();

    store.openModal('create', 'profile');
    await nextTick();

    expect(tabs()).toEqual([]);
    expect(store.state.tab).toBe('content');
    expect(host.textContent).toContain('First name');
    expect(button('Generate token')).toBeUndefined();

    await openRecord();

    expect(tabs()).toEqual(['Content', 'API tokens']);
    expect(store.state.tab).toBe('content');
});

it('shows the token tab only on the records the field is limited to', async () => {
    mountProfile({ record_ids_only: [9] });
    await openRecord(7);

    expect(tabs()).toEqual([]);
    expect(host.textContent).toContain('First name');
    store.state.tab = 'api_tokens';
    await nextTick();
    expect(button('Generate token')).toBeUndefined();
    expect(adminRequest).not.toHaveBeenCalled();

    store.openModal('create', 'profile');
    await openRecord(9);

    expect(tabs()).toEqual(['Content', 'API tokens']);
});

it('hides the token tab when the form draws its field in no tab', async () => {
    mountProfile({ section: 'seo' });
    await openRecord(7);

    expect(tabs()).toEqual([]);
    expect(host.textContent).toContain('First name');
});

it.each(['close', 'Cancel'])('removes the generated token when the profile closes with %s', async (action) => {
    await openProfile();
    adminRequest.mockResolvedValueOnce({ ok: true, data: { token: 'test-secret' } });
    button('Generate token').click();
    await vi.waitFor(() => expect(host.querySelector('input[readonly]')?.value).toBe('test-secret'));

    (action === 'close' ? host.querySelector('button.vue-modal-close') : button(action)).click();
    await nextTick();

    expect(store.state.open).toBe(false);
    expect(host.querySelector('input[readonly]')).toBeNull();
    expect(host.innerHTML).not.toContain('test-secret');

    store.openModal('edit', 'profile');
    await nextTick();
    pressTab('API tokens');
    await vi.waitFor(() => expect(button('Generate token')).toBeDefined());
    expect(host.querySelector('input[readonly]')).toBeNull();
});

it('discards a generation response that arrives after the profile closed', async () => {
    await openProfile();
    let finishGeneration;
    adminRequest.mockImplementationOnce(() => new Promise(resolve => { finishGeneration = resolve; }));
    button('Generate token').click();

    host.querySelector('button.vue-modal-close').click();
    await nextTick();
    finishGeneration({ ok: true, data: { token: 'late-secret' } });
    await nextTick();

    expect(host.querySelector('input[readonly]')).toBeNull();
    expect(host.innerHTML).not.toContain('late-secret');
    expect(adminRequest).toHaveBeenCalledTimes(2);
});
