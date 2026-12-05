import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp } from 'vue';
import { createI18n } from 'vue-i18n';
import AdminApiTokens from './AdminApiTokens.vue';
import { notifyConfirm, notifyError } from '../composable/useNotifier';
import en from '../../admin/lang/en.json';

vi.mock('../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

const flushPromises = () => new Promise(resolve => setTimeout(resolve));

const urls = { index: '/admin/api/api-tokens/__adminUser__', store: '/admin/api/api-tokens/__adminUser__', destroyAll: '/admin/api/api-tokens/__adminUser__', destroy: '/admin/api/api-tokens/__adminUser__/__token__' };
const stored = { id: 3, name: 'Import', created_at: '2026-11-01T10:00:00+00:00', last_used_at: null };
const envelope = data => new Response(JSON.stringify({ status: 'OK', data }));
const list = (canCreate, tokens) => envelope({ canCreate, tokens });
const button = (host, text) => [...host.querySelectorAll('button')].find(element => element.textContent.trim() === text);

let app;

/** Mounted as the modals do: the field built without a record, the operator named by the modal. */
async function mount(ownerId = 7) {
    const host = document.createElement('div');
    document.body.append(host);
    const props = { data: { ownerId: null, urls }, ownerId };
    app = createApp(AdminApiTokens, props);
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount(host);
    await flushPromises();
    return host;
}

beforeEach(() => {
    vi.clearAllMocks();
    vi.stubGlobal('fetch', vi.fn());
});
afterEach(() => {
    app?.unmount();
    vi.unstubAllGlobals();
    document.body.innerHTML = '';
});

it('lets the owner generate a token and shows it once, until the form is mounted again', async () => {
    fetch.mockResolvedValueOnce(list(true, []))
        .mockResolvedValueOnce(envelope({ token: '3|secret' }))
        .mockResolvedValueOnce(list(true, [stored]));
    let host = await mount();

    const input = host.querySelector('input[type="text"]');
    input.value = 'Import';
    input.dispatchEvent(new Event('input'));
    button(host, 'Generate token').click();
    await flushPromises();

    expect(fetch.mock.calls[0][0]).toBe('/admin/api/api-tokens/7');
    expect(fetch.mock.calls[1][0]).toBe('/admin/api/api-tokens/7');
    expect(JSON.parse(fetch.mock.calls[1][1].body)).toEqual({ name: 'Import' });
    expect(host.querySelector('input[readonly]').value).toBe('3|secret');
    expect(host.textContent).toContain('Import');

    app.unmount();
    fetch.mockResolvedValueOnce(list(true, [stored]));
    host = await mount();
    expect(host.querySelector('input[readonly]')).toBeNull();
    expect(host.innerHTML).not.toContain('3|secret');
});

it('offers a super user on another operator the list and revocation, not generation', async () => {
    fetch.mockResolvedValueOnce(list(false, [stored]));
    const host = await mount();

    expect(button(host, 'Generate token')).toBeUndefined();
    expect(button(host, 'Revoke')).toBeDefined();
    expect(button(host, 'Revoke all')).toBeDefined();
});

it('revokes a token only after the confirmation dialog accepts', async () => {
    fetch.mockResolvedValueOnce(list(true, [stored]));
    const host = await mount();

    notifyConfirm.mockResolvedValueOnce({ isConfirmed: false });
    button(host, 'Revoke').click();
    await flushPromises();
    expect(notifyConfirm).toHaveBeenCalledTimes(1);
    expect(fetch).toHaveBeenCalledTimes(1);

    notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
    fetch.mockResolvedValueOnce(envelope(null)).mockResolvedValueOnce(list(true, []));
    button(host, 'Revoke').click();
    await flushPromises();
    expect(fetch.mock.calls[1][0]).toBe('/admin/api/api-tokens/7/3');
    expect(fetch.mock.calls[1][1].method).toBe('DELETE');
    expect(host.textContent).toContain('No API tokens.');
});

it('hides the whole field when the list is refused', async () => {
    fetch.mockResolvedValueOnce(new Response(JSON.stringify({ status: 'KO', msg: 'Forbidden' }), { status: 403 }));
    const host = await mount();

    expect(host.textContent.trim()).toBe('');
    expect(notifyError).not.toHaveBeenCalled();
});

it('shows nothing and asks for nothing until the modal holds a record', async () => {
    const host = await mount(null);

    expect(fetch).not.toHaveBeenCalled();
    expect(host.textContent.trim()).toBe('');
});
