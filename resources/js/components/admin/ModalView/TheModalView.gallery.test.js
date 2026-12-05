import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick } from 'vue';
import { createPinia } from 'pinia';
import TheModalView from './TheModalView.vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore';
import { notifyError } from '../../composable/useNotifier';
import i18n from '../../../admin/i18n/i18n';
import { initMediaGalleries } from '../../../admin/media-gallery';

vi.mock('../../composable/useNotifier', () => ({ notifyError: vi.fn(), notify: vi.fn(), notifyConfirm: vi.fn() }));
vi.mock('vue-draggable-plus', () => ({ useDraggable: () => ({ pause: vi.fn(), resume: vi.fn() }) }));
vi.mock('../../BaseComponent/ModalComponent.vue', () => ({
    default: defineComponent({ setup: (_props, { slots }) => () => h('div', [slots['modal-body']?.(), slots['modal-footer']?.()]) }),
}));

let app;
let store;
let media;
let saveResponse;
let refreshResponse;
let order;

/** The gallery partial as the server renders it: media 4 is the one the modal edits. */
function galleryHtml() {
    return order.map((id) => `<li id="box_media_${id}"><span id="box_media_${id}_text">${id === 4 ? media.title : 'Other'}</span>
        <button type="button" data-role="publish-media" data-media-id="${id}" role="switch" aria-checked="${id === 4 ? !!media.is_active : true}"></button>
        <button type="button" data-role="move-media" data-direction="up"></button>
        <button type="button" data-role="move-media" data-direction="down"></button></li>`).join('');
}

beforeEach(() => {
    vi.clearAllMocks();
    i18n.global.locale.value = 'en';
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    vi.stubGlobal('_CURSECTION', 'articles');
    vi.stubGlobal('_CURMODEL', 'Article');
    media = { id: 4, title: 'Image', is_active: 1, collection_name: 'images' };
    order = [4];
    saveResponse = (saved) => Response.json({ status: 'OK', data: saved });
    refreshResponse = () => new Response(galleryHtml(), { headers: { 'Content-Type': 'text/html' } });
    vi.stubGlobal('fetch', vi.fn(async (url, options) => {
        if (url === '/admin/api/attached-media/articles/7/4') {
            if (options.method === 'POST') {
                const saved = { ...media, ...JSON.parse(options.body) };
                const response = saveResponse(saved);
                if (response.ok) media = saved;
                return response;
            }
            return Response.json({ status: 'OK', data: media });
        }
        if (url === `/admin/api/updateHtml/articles/7/${media.collection_name}`) return refreshResponse();
        if (url.startsWith('/admin/api/updateMediaSortList/') || url.startsWith('/admin/api/image-publication/')) return Response.json({ status: 'OK' });
        throw new Error(`Unexpected request: ${url}`);
    }));
    document.head.innerHTML = '<meta name="csrf-token" content="csrf">';
    document.body.innerHTML = `<form>
        <ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/articles/7/images" data-sort-url="/admin/api/updateMediaSortList/articles/7/images" data-publication-url="/admin/api/image-publication/articles/7">${galleryHtml()}</ul>
        <ul id="simpleDocGallery" data-refresh-url="/admin/api/updateHtml/articles/7/docs" data-sort-url="/admin/api/updateMediaSortList/articles/7/docs">${galleryHtml()}</ul>
    </form><div id="modal"></div>`;
    const pinia = createPinia();
    app = createApp(TheModalView, {
        config: { is_active: { type: 'boolean', label: 'Published' } },
        modalConfig: { section: 'media', title: 'Media', model: 'Media' },
        reloadPage: false,
        attachedToRecord: '7',
    });
    app.use(pinia);
    app.use(i18n);
    app.mount('#modal');
    store = useModalViewStore(pinia);
});

afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

async function savePublication(published) {
    await store.openRecord('edit', '4');
    await nextTick();
    const checkbox = document.querySelector('#editForm input[type="checkbox"]');
    checkbox.checked = published;
    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
    await nextTick();
    document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await vi.waitFor(() => expect(store.state.processing).toBe(false));
}

it.each([false, true])('shows publication=%s in the gallery after saving it through the media modal', async (published) => {
    media.is_active = published ? 0 : 1;
    document.getElementById('simpleGallery').innerHTML = galleryHtml();

    await savePublication(published);

    expect(media.is_active).toBe(published);
    await vi.waitFor(() => expect(document.querySelector('#simpleGallery [data-role="publish-media"]').getAttribute('aria-checked')).toBe(String(published)));
    expect(notifyError).not.toHaveBeenCalled();
});

it('keeps the gallery state and does not refresh when the modal save is rejected', async () => {
    saveResponse = () => Response.json({ status: 'KO', msg: 'Media is locked.' }, { status: 403 });

    await savePublication(false);

    expect(document.querySelector('#simpleGallery [data-role="publish-media"]').getAttribute('aria-checked')).toBe('true');
    expect(media.is_active).toBe(1);
    expect(fetch.mock.calls.some(([url]) => url.includes('updateHtml'))).toBe(false);
    expect(notifyError).toHaveBeenCalledExactlyOnceWith('Media is locked.');
    expect(store.state.open).toBe(true);
});

const failedRefresh = () => new Response('Server failure', { status: 500 });
const galleryOf = (collection) => document.getElementById(collection === 'docs' ? 'simpleDocGallery' : 'simpleGallery');
const alert = () => document.querySelector('#modal [role="alert"]');
const retryButton = () => Array.from(document.querySelectorAll('#modal button')).find((button) => button.textContent.trim() === 'Refresh gallery');
const writes = () => fetch.mock.calls.filter(([url, options]) => url.startsWith('/admin/api/attached-media/') && options?.method === 'POST');
const refreshes = () => fetch.mock.calls.filter(([url]) => url.includes('updateHtml'));

async function retry() {
    retryButton().click();
    await nextTick();
    await vi.waitFor(() => expect(store.state.processing).toBe(false));
}

it('tells a saved media whose gallery refresh failed apart from a failed save, and unlocks the modal', async () => {
    refreshResponse = failedRefresh;

    await savePublication(false);

    await vi.waitFor(() => expect(alert()?.textContent).toContain('The media was saved, but the gallery could not be refreshed.'));
    expect(retryButton().disabled).toBe(false);
    expect(notifyError).not.toHaveBeenCalled();
    expect(media.is_active).toBe(false);
    expect(document.querySelector('#simpleGallery [data-role="publish-media"]').getAttribute('aria-checked')).toBe('true');
    expect(store.state.processing).toBe(false);
    expect(store.state.open).toBe(true);
});

it.each(['images', 'docs'])('recovers the %s gallery with a refresh-only retry, and a later reorder starts from the server order', async (collection) => {
    media.collection_name = collection;
    order = [4, 5];
    galleryOf(collection).innerHTML = galleryHtml();
    initMediaGalleries();
    refreshResponse = failedRefresh;
    await savePublication(false);
    await vi.waitFor(() => expect(retryButton()).toBeDefined());

    order = [5, 4];
    refreshResponse = () => new Response(galleryHtml(), { headers: { 'Content-Type': 'text/html' } });
    await retry();

    expect(alert()).toBeNull();
    expect(writes()).toHaveLength(1);
    expect(refreshes()).toHaveLength(2);
    expect(notifyError).not.toHaveBeenCalled();
    const gallery = galleryOf(collection);
    expect(Array.from(gallery.children).map((item) => item.id)).toEqual(['box_media_5', 'box_media_4']);

    gallery.querySelector('#box_media_4 [data-role="move-media"][data-direction="up"]').click();
    await vi.waitFor(() => expect(fetch.mock.calls.some(([url]) => url.includes('updateMediaSortList'))).toBe(true));
    const [sortUrl, sortOptions] = fetch.mock.calls.find(([url]) => url.includes('updateMediaSortList'));
    expect(sortUrl).toBe(`/admin/api/updateMediaSortList/articles/7/${collection}`);
    expect(new URLSearchParams(sortOptions.body).getAll('media[]')).toEqual(['4', '5']);
});

it('keeps the image actions working on the recovered gallery', async () => {
    initMediaGalleries();
    refreshResponse = failedRefresh;
    await savePublication(false);
    await vi.waitFor(() => expect(retryButton()).toBeDefined());
    refreshResponse = () => new Response(galleryHtml(), { headers: { 'Content-Type': 'text/html' } });
    await retry();

    document.querySelector('#simpleGallery [data-role="publish-media"]').click();

    await vi.waitFor(() => expect(fetch.mock.calls.some(([url, options]) => url === '/admin/api/image-publication/articles/7' && options.method === 'PATCH')).toBe(true));
    expect(writes()).toHaveLength(1);
});

it('keeps offering the retry once, without notifying, when the retry fails again', async () => {
    refreshResponse = failedRefresh;
    await savePublication(false);
    await vi.waitFor(() => expect(retryButton()).toBeDefined());

    await retry();

    expect(document.querySelectorAll('#modal [role="alert"]')).toHaveLength(1);
    expect(retryButton().disabled).toBe(false);
    expect(notifyError).not.toHaveBeenCalled();
    expect(writes()).toHaveLength(1);
    expect(refreshes()).toHaveLength(2);
});

it('disables saving and the retry while the retried refresh runs', async () => {
    refreshResponse = failedRefresh;
    await savePublication(false);
    await vi.waitFor(() => expect(retryButton()).toBeDefined());
    let finishRefresh;
    refreshResponse = () => new Promise((resolve) => { finishRefresh = resolve; });

    retryButton().click();
    await vi.waitFor(() => expect(finishRefresh).toBeTypeOf('function'));
    await nextTick();
    expect(retryButton().disabled).toBe(true);
    expect(document.querySelector('button[form="editForm"]').disabled).toBe(true);
    finishRefresh(new Response(galleryHtml(), { headers: { 'Content-Type': 'text/html' } }));

    await vi.waitFor(() => expect(alert()).toBeNull());
    expect(document.querySelector('button[form="editForm"]').disabled).toBe(false);
    expect(document.querySelector('#simpleGallery [data-role="publish-media"]').getAttribute('aria-checked')).toBe('false');
});

it('forgets the failed refresh when the modal opens again', async () => {
    refreshResponse = failedRefresh;
    await savePublication(false);
    await vi.waitFor(() => expect(retryButton()).toBeDefined());

    store.state.open = false;
    await nextTick();
    await store.openRecord('edit', '4');
    await nextTick();

    expect(alert()).toBeNull();
});

it('disables saving until the gallery refresh finishes', async () => {
    let finishRefresh;
    refreshResponse = () => new Promise((resolve) => { finishRefresh = resolve; });
    await store.openRecord('edit', '4');
    await nextTick();
    const checkbox = document.querySelector('#editForm input[type="checkbox"]');
    checkbox.checked = false;
    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
    await nextTick();

    document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await vi.waitFor(() => expect(finishRefresh).toBeTypeOf('function'));
    await nextTick();
    expect(document.querySelector('button[form="editForm"]').disabled).toBe(true);
    finishRefresh(new Response(galleryHtml(), { headers: { 'Content-Type': 'text/html' } }));

    await vi.waitFor(() => expect(document.querySelector('button[form="editForm"]').disabled).toBe(false));
    expect(document.querySelector('#simpleGallery [data-role="publish-media"]').getAttribute('aria-checked')).toBe('false');
});
