import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, h, nextTick, ref } from 'vue';
import MediaEditComponent from './MediaEditComponent.vue';
import { notify, notifyError } from '../../composable/useNotifier';
import i18n from '../../../admin/i18n/i18n';

vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn() }));

beforeEach(() => {
    vi.clearAllMocks();
    i18n.global.locale.value = 'en';
});

function htmlResponse(content) {
    return new Response(content, { headers: { 'Content-Type': 'text/html; charset=UTF-8' } });
}

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

function mountSidebar(mediaId) {
    document.body.innerHTML = '<div id="app"></div>';
    app = createApp({ render: () => h(MediaEditComponent, { mediaId: mediaId.value }) });
    app.mount('#app');
}

function sidebarForm(id) {
    return `<form action="/admin/file-manager/edit/${id}">
        <locale-tabs :locales="{&quot;en&quot;:&quot;English&quot;,&quot;it&quot;:&quot;Italiano&quot;}" label="Language" heading="">
            <div class="cssRow"><input name="file_name" value="photo-${id}.jpg"></div>
            <tabs-content value="en" lang="en" force-mount class="p-0">
                <input name="title" value="English title ${id}">
            </tabs-content>
            <tabs-content value="it" lang="it" force-mount class="p-0">
                <input name="title_it" value="{{ literal translation }}">
                <textarea name="alt_it">{{ literal alt }}</textarea>
            </tabs-content>
        </locale-tabs>
        <admin-tooltip text="Delete media ${id}"><a href="#" data-delete-image>Delete</a></admin-tooltip>
    </form>`;
}

const tab = (locale) => document.querySelector(`[role="tab"][data-tab-value="${locale}"]`);
const panel = (locale) => document.querySelector(`[role="tabpanel"][data-tab-value="${locale}"]`);

/** Selects a language the way a click does: reka selects a tab on mousedown. */
async function selectLocale(locale) {
    tab(locale).dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
}

/** Holds each metadata load until the test settles it; a save answers at once. */
function holdLoads() {
    const loads = new Map();
    const fetch = vi.fn((url, options = {}) => options.method === 'POST'
        ? Promise.resolve(Response.json({ message: 'Saved' }))
        : new Promise((resolve, reject) => loads.set(Number(url.split('/').at(-1)), { resolve, reject })));
    vi.stubGlobal('fetch', fetch);
    return { loads, fetch };
}

async function settle() {
    for (let tick = 0; tick < 5; tick++) {
        await new Promise((resolve) => setTimeout(resolve));
        await nextTick();
    }
}

const serverError = () => new Response('<html>Error</html>', { status: 500 });
const loader = () => document.querySelector('#sidebar-content [role="status"]');
const submit = () => document.querySelector('form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

it.each([[1, 2], [2, 1]])('mounts only the form of the current selection when the responses arrive in order %s then %s', async (first, second) => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const { loads, fetch } = holdLoads();
    const mediaId = ref('1');
    mountSidebar(mediaId);
    mediaId.value = '2';
    await nextTick();
    expect([...loads.keys()]).toEqual([1, 2]);

    loads.get(first).resolve(htmlResponse(sidebarForm(first)));
    loads.get(second).resolve(htmlResponse(sidebarForm(second)));
    await settle();

    expect(document.querySelectorAll('form')).toHaveLength(1);
    expect(document.querySelector('form').getAttribute('action')).toBe('/admin/file-manager/edit/2');
    expect(document.querySelector('[name="title"]').value).toBe('English title 2');
    expect(loader()).toBeNull();
    submit();
    await vi.waitFor(() => expect(notify).toHaveBeenCalledExactlyOnceWith('Saved', 'success'));
    expect(fetch.mock.lastCall[0]).toBe('/admin/file-manager/edit/2');
});

it('drops the previous form as soon as another media is selected, so it cannot be saved meanwhile', async () => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const { loads, fetch } = holdLoads();
    const mediaId = ref('1');
    mountSidebar(mediaId);
    await nextTick();
    loads.get(1).resolve(htmlResponse(sidebarForm(1)));
    await vi.waitFor(() => expect(tab('it')).not.toBeNull());
    const oldTitle = document.querySelector('[name="title"]');
    document.querySelector('[data-delete-image]').focus();
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Delete media 1'));

    mediaId.value = '2';
    await nextTick();

    expect(document.querySelector('form')).toBeNull();
    expect(oldTitle.isConnected).toBe(false);
    expect(loader()).not.toBeNull();
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')).toBeNull());

    loads.get(2).resolve(htmlResponse(sidebarForm(2)));
    await vi.waitFor(() => expect(document.querySelector('[name="title"]')?.value).toBe('English title 2'));
    document.querySelector('[data-delete-image]').focus();
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Delete media 2'));
    document.querySelector('[data-delete-image]').blur();
    expect(document.querySelectorAll('[role="tab"]')).toHaveLength(2);
    await selectLocale('it');
    expect(panel('it').dataset.state).toBe('active');
    expect(fetch.mock.calls.filter(([, options]) => options?.method === 'POST')).toHaveLength(0);
});

it('ignores a late failure of the previous selection', async () => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const { loads } = holdLoads();
    const mediaId = ref('1');
    mountSidebar(mediaId);
    mediaId.value = '2';
    await nextTick();

    loads.get(1).resolve(serverError());
    await settle();

    expect(notifyError).not.toHaveBeenCalled();
    expect(loader()).not.toBeNull();

    loads.get(2).resolve(htmlResponse(sidebarForm(2)));
    await vi.waitFor(() => expect(document.querySelector('[name="title"]')?.value).toBe('English title 2'));
    expect(notifyError).not.toHaveBeenCalled();
});

it('keeps no form after the current selection fails, even when the previous one answers later', async () => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const { loads } = holdLoads();
    const mediaId = ref('1');
    mountSidebar(mediaId);
    mediaId.value = '2';
    await nextTick();

    loads.get(2).resolve(serverError());
    await settle();
    loads.get(1).resolve(htmlResponse(sidebarForm(1)));
    await settle();

    expect(document.querySelector('form')).toBeNull();
    expect(loader()).toBeNull();
    expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
});

it.each([
    ['answers', (load) => load.resolve(htmlResponse(sidebarForm(1)))],
    ['fails', (load) => load.resolve(serverError())],
])('a deselection voids the pending load, whether it later %s', async (_label, settleLoad) => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const { loads } = holdLoads();
    const mediaId = ref('1');
    mountSidebar(mediaId);
    await nextTick();

    mediaId.value = null;
    await nextTick();
    expect(loader()).toBeNull();
    settleLoad(loads.get(1));
    await settle();

    expect(document.querySelector('form')).toBeNull();
    expect(loader()).toBeNull();
    expect(notifyError).not.toHaveBeenCalled();
});

it('reports nothing for a load that fails after the sidebar is gone', async () => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const { loads } = holdLoads();
    mountSidebar(ref('1'));
    await nextTick();

    app.unmount();
    app = undefined;
    loads.get(1).reject(new TypeError('offline'));
    await settle();

    expect(notifyError).not.toHaveBeenCalled();
});

it('keeps every language in the form after switching, and saves them all', async () => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const fetch = vi.fn(async (url) => htmlResponse(sidebarForm(url.endsWith('/2') ? 2 : 1)));
    vi.stubGlobal('fetch', fetch);
    const mediaId = ref('1');
    mountSidebar(mediaId);
    await vi.waitFor(() => expect(tab('en')).not.toBeNull());

    expect(tab('en').getAttribute('aria-selected')).toBe('true');
    expect(panel('it').dataset.state).toBe('inactive');
    expect(document.querySelector('[name="title_it"]').value).toBe('{{ literal translation }}');
    expect(document.querySelector('[name="alt_it"]').value).toBe('{{ literal alt }}');

    await selectLocale('it');
    expect(panel('it').dataset.state).toBe('active');
    expect(panel('en').dataset.state).toBe('inactive');
    document.querySelector('[name="title_it"]').value = 'Unsaved title';
    expect(document.querySelector('[name="title"]').isConnected).toBe(true);

    fetch.mockImplementationOnce(async () => new Response(JSON.stringify({ message: 'Saved' }), { headers: { 'Content-Type': 'application/json' } }));
    document.querySelector('form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
    const sent = fetch.mock.calls[1][1].body;
    expect(sent.get('title')).toBe('English title 1');
    expect(sent.get('title_it')).toBe('Unsaved title');
    expect(sent.get('alt_it')).toBe('{{ literal alt }}');
    await vi.waitFor(() => expect(notify).toHaveBeenCalledExactlyOnceWith('Saved', 'success'));

    mediaId.value = '2';
    await vi.waitFor(() => expect(document.querySelector('[name="title"]')?.value).toBe('English title 2'));
    await vi.waitFor(() => expect(panel('it')?.dataset.state).toBe('active'));

    mediaId.value = null;
    await nextTick();
    expect(document.querySelector('form')).toBeNull();
});

it.each([
    ['HTTP 401', async () => new Response('Unauthenticated', { status: 401 })],
    ['HTTP 500', async () => new Response('<html>Error</html>', { status: 500 })],
    ['a login redirect', async () => {
        const response = htmlResponse('<form>Login</form>');
        Object.defineProperty(response, 'redirected', { value: true });
        return response;
    }],
    ['a network failure', async () => { throw new TypeError('offline'); }],
])('drops the previous form, stops loading and notifies once after %s', async (_label, failure) => {
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    const fetch = vi.fn(async () => htmlResponse(sidebarForm(1)));
    vi.stubGlobal('fetch', fetch);
    const mediaId = ref('1');
    mountSidebar(mediaId);
    await vi.waitFor(() => expect(document.querySelector('[name="title"]')?.value).toBe('English title 1'));
    let fail;
    fetch.mockImplementationOnce(() => new Promise((resolve, reject) => {
        fail = () => failure().then(resolve, reject);
    }));

    mediaId.value = '2';
    await nextTick();
    expect(document.querySelector('#sidebar-content [role="status"]')).not.toBeNull();
    fail();

    await vi.waitFor(() => expect(document.querySelector('#sidebar-content [role="status"]')).toBeNull());
    expect(document.querySelector('form')).toBeNull();
    expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
    expect(fetch.mock.calls[1]).toEqual(['/admin/api/file-manager/edit/2', expect.objectContaining({
        method: 'GET', headers: expect.objectContaining({ 'X-Requested-With': 'XMLHttpRequest' }),
    })]);
});
