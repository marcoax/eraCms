import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';

import { createI18n } from 'vue-i18n';
import en from '../../../admin/lang/en.json';

// FilePond's DOM renderer relies on browser-only NamedNodeMap behaviour. Keep its public
// boundary here: the process call per file and `processfiles` once the queue is done.
vi.mock('vue-filepond', async () => {
    const { defineComponent, h } = await import('vue');
    return {
        default: () => defineComponent({
            props: { id: { type: String, required: true }, name: { type: String, required: true }, server: { type: Object, required: true } },
            emits: ['processfiles'],
            setup(props, { emit }) {
                const upload = (files) => {
                    let pending = files.length;
                    files.forEach((file) => props.server.process(props.name, file, {}, () => --pending || emit('processfiles'), () => {}, () => {}, () => {}));
                };
                return () => h('input', { id: props.id, type: 'file', onChange: (event) => upload(Array.from(event.target.files)) });
            },
        }),
    };
});
vi.mock('../../composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn(async () => ({ isConfirmed: true })) }));

const { default: FileManagerModal } = await import('./FileManagerModal.vue');
const { notifyError, notifyConfirm } = await import('../../composable/useNotifier');

const library = [
    { id: 5, title: 'Beach', media_type: 'images', file_ext: 'jpg', category: '', cover_image: '/beach.jpg' },
    { id: 7, title: 'Mountain', media_type: 'images', file_ext: 'jpg', category: '', cover_image: '/mountain.jpg', url: '/media/mountain.jpg' },
    { id: 11, title: '', file_name: 'summer-photo.webp', media_type: 'images', file_ext: 'webp', category: '', cover_image: '/untitled.webp' },
    { id: 9, title: 'Handbook', media_type: 'docs', file_ext: 'pdf', category: '', icon: 'pdf', url: '/docs/handbook.pdf' },
];

let app;
let request;
let uploads;
let requests;
let saveResponse;
let deleteResponse;
let gridResponse;
let editResponse;
let pending;

beforeEach(() => {
    vi.clearAllMocks();
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    vi.stubGlobal('urlAjaxHandlerCms', '/admin/api/');
    vi.stubGlobal('XMLHttpRequest', vi.fn(function () {
        request = { upload: {}, status: 200, open: vi.fn(), setRequestHeader: vi.fn(), send: vi.fn(), abort: vi.fn() };
        uploads.push(request);
        return request;
    }));
    requests = [];
    uploads = [];
    saveResponse = () => Response.json({ status: 'OK', msg: 'Saved' });
    deleteResponse = () => Response.json({ status: 'OK', msg: 'Deleted' });
    gridResponse = () => Response.json({ status: 'OK', data: [{ id: 17, title: 'Uploaded', media_type: 'images', file_ext: 'png', category: '', cover_image: '/up.png' }, ...library] });
    editResponse = () => new Response('<form id="filemanager-edit-form" action="/admin/api/file-manager/edit/7"><input name="title" value="Mountain"><button type="submit">Save</button></form>', { headers: { 'Content-Type': 'text/html' } });
    vi.stubGlobal('fetch', vi.fn(async (url, options = {}) => {
        requests.push({ url, method: options.method ?? 'GET', body: options.body });
        if (url.includes('file-manager/grid')) {
            return gridResponse();
        }
        if (options.method === 'POST') {
            return saveResponse();
        }
        if (options.method === 'DELETE') {
            return deleteResponse();
        }
        return editResponse();
    }));
});

afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

async function render(props = {}) {
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-token">';
    document.body.innerHTML = `<form>
        <input type="hidden" name="image_media_id" value="">
        <a href="#" class="filemanager-select" data-input="image_media_id" data-collection="images" data-media-category-id="">Upload</a>
        <input type="hidden" name="cover_media_id" value="5">
        <a href="#" class="filemanager-select" data-input="cover_media_id" data-collection="" data-media-category-id="3">Upload</a>
        <input type="hidden" name="doc_media_id" value="9">
        <button type="button" class="filemanager-select" data-input="doc_media_id" data-collection="docs">Upload document</button>
    </form><div id="modal"></div>`;
    app = createApp(FileManagerModal, {
        uploadTexts: { drop: 'Drop files here or', browse: 'browse', extensions: ['png', 'pdf'], hint: '', photo: 'Take or add photos', error: 'Upload failed.' },
        ...props,
    });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#modal');
    await settle();
}

async function settle() {
    for (let tick = 0; tick < 5; tick++) {
        await new Promise((resolve) => setTimeout(resolve));
        await nextTick();
    }
}

const gridRequests = () => requests.filter((sent) => sent.url.includes('file-manager/grid'));
const field = (name) => document.querySelector(`input[name="${name}"]`);
const modal = () => document.querySelector('.filemanager-dialog');
const isOpen = () => modal() !== null;
const button = (text) => Array.from(modal().querySelectorAll('button')).find((candidate) => candidate.textContent.trim() === text);
const thumbnail = (title) => Array.from(modal().querySelectorAll('.thumbnail-item')).find((item) => item.textContent.includes(title));

async function open(name) {
    document.querySelector(`[data-input="${name}"]`).click();
    await settle();
}

async function choose(title) {
    thumbnail(title).querySelector('button[aria-pressed]').click();
    await settle();
}

/** Desktop: each card carries its own delete button. */
const deleteButton = (title) => thumbnail(title).querySelector('[data-delete-media]');

async function click(text) {
    button(text).click();
    await settle();
}

/** Holds each response of a kind until the test settles it, in the order requested. */
function hold() {
    const held = [];
    const respond = () => new Promise((resolve) => held.push(resolve));
    return { held, respond };
}

/** The library as a refresh returns it, with Mountain renamed. */
const libraryRenamed = (title) => Response.json({ status: 'OK', data: library.map((item) => item.id === 7 ? { ...item, title } : item) });
const saveMetadata = async () => {
    document.querySelector('#filemanager-edit-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await settle();
};

describe('file manager modal', () => {
    it('opens for the clicked field, filtered by its collection only', async () => {
        await render();
        expect(isOpen()).toBe(false);

        await open('cover_media_id');

        expect(isOpen()).toBe(true);
        expect(gridRequests().map((sent) => sent.url)).toEqual(['/admin/api/file-manager/grid/5']);
        expect(thumbnail('Beach').classList).toContain('active');

        await choose('Mountain');
        await click('Insert');

        expect(field('cover_media_id').value).toBe('7');
        expect(field('image_media_id').value).toBe('');
    });

    it('filters the library by the search text', async () => {
        await render();
        await open('cover_media_id');
        const search = modal().querySelector('input[name="searchText"]');

        search.value = 'mount';
        search.dispatchEvent(new Event('input'));
        await settle();

        expect(thumbnail('Mountain')).toBeDefined();
        expect(thumbnail('Beach')).toBeUndefined();
    });

    it('switches tabs by keyboard without committing the pending selection', async () => {
        await render();
        await open('cover_media_id');
        await choose('Mountain');
        const tabs = modal().querySelectorAll('[role="tab"]');
        const libraryTab = tabs[1];
        libraryTab.focus();

        libraryTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }));
        await settle();

        expect(tabs[0].getAttribute('aria-selected')).toBe('true');
        expect(document.activeElement).toBe(tabs[0]);
        expect(modal().querySelector('#file_manager_upload')).not.toBeNull();
        expect(field('cover_media_id').value).toBe('5');

        tabs[0].dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
        await settle();

        expect(libraryTab.getAttribute('aria-selected')).toBe('true');
        expect(thumbnail('Mountain').querySelector('[aria-pressed]').getAttribute('aria-pressed')).toBe('true');
        expect(field('cover_media_id').value).toBe('5');
    });

    it('does not delete or select a media when its confirmation is cancelled', async () => {
        await render();
        await open('cover_media_id');
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: false });

        await choose('Mountain');
        deleteButton('Mountain').click();
        await settle();

        expect(requests.filter((sent) => sent.method === 'DELETE')).toHaveLength(0);
        expect(notifyConfirm.mock.lastCall[4]).toMatchObject({ destructive: true });
        expect(thumbnail('Mountain')).toBeDefined();
        expect(thumbnail('Mountain').querySelector('[aria-pressed]').getAttribute('aria-pressed')).toBe('true');
    });

    it('opens an empty field on the upload tab', async () => {
        await render();

        await open('image_media_id');

        expect(modal().querySelector('#file_manager_upload')).not.toBeNull();
        expect(modal().querySelector('.thumbnail-item')).toBeNull();
        expect(requests).toHaveLength(0);
    });

    it('changes the field only on confirmation', async () => {
        await render();
        const changed = vi.fn();
        field('cover_media_id').addEventListener('change', changed);
        await open('cover_media_id');

        await choose('Mountain');

        expect(field('cover_media_id').value).toBe('5');
        expect(changed).not.toHaveBeenCalled();

        await click('Insert');

        expect(field('cover_media_id').value).toBe('7');
        expect(changed).toHaveBeenCalledTimes(1);
        expect(isOpen()).toBe(false);
    });

    it.each([
        ['the close button', async () => click('Close')],
        ['the escape key', async () => {
            document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
            await settle();
        }],
    ])('leaves the field unchanged and forgets the pending choice when closed with %s', async (_label, close) => {
        await render();
        await open('cover_media_id');
        await choose('Mountain');

        await close();

        expect(isOpen()).toBe(false);
        expect(field('cover_media_id').value).toBe('5');

        await open('cover_media_id');

        expect(thumbnail('Beach').classList).toContain('active');
        expect(thumbnail('Mountain').classList).not.toContain('active');
    });

    it('clears the field when the selection is reset and then confirmed', async () => {
        await render();
        await open('cover_media_id');

        await click('Reset selection');

        expect(modal().querySelector('.thumbnail-item.active')).toBeNull();
        expect(field('cover_media_id').value).toBe('5');

        await click('Insert');

        expect(field('cover_media_id').value).toBe('');
    });

    it('uploads several files and selects the last one once the queue is done, pending confirmation', async () => {
        await render();
        await open('image_media_id');
        const input = document.getElementById('file_manager_upload');
        Object.defineProperty(input, 'files', { value: [
            new File(['first'], 'first.png', { type: 'image/png' }),
            new File(['picture'], 'up.png', { type: 'image/png' }),
        ] });
        input.dispatchEvent(new Event('change'));

        expect(uploads).toHaveLength(2);
        const body = uploads[1].send.mock.calls[0][0];
        expect(uploads[1].open).toHaveBeenCalledWith('POST', '/admin/api/filemanager/upload');
        expect(body.get('Filedata').name).toBe('up.png');
        expect(body.get('_token')).toBe('csrf-token');

        uploads[0].responseText = JSON.stringify({ status: 'OK', id: 16, data: 'images' });
        uploads[0].onload();
        await settle();

        expect(modal().querySelector('#file_manager_upload')).not.toBeNull();
        expect(gridRequests()).toHaveLength(0);

        uploads[1].responseText = JSON.stringify({ status: 'OK', id: 17, data: 'images' });
        uploads[1].onload();
        await settle();

        expect(gridRequests().map((sent) => sent.url)).toEqual(['/admin/api/file-manager/grid/17?collection=images']);
        expect(thumbnail('Uploaded').classList).toContain('active');
        expect(field('image_media_id').value).toBe('');

        await click('Insert');

        expect(field('image_media_id').value).toBe('17');
    });

    it('shows the upload error and keeps the upload tab', async () => {
        await render();
        await open('image_media_id');
        const input = document.getElementById('file_manager_upload');
        Object.defineProperty(input, 'files', { value: [new File(['exe'], 'virus.exe')] });
        input.dispatchEvent(new Event('change'));

        request.status = 422;
        request.responseText = JSON.stringify({ message: 'The file type is not allowed.' });
        request.onload();
        await settle();

        expect(modal().textContent).toContain('The file type is not allowed.');
        expect(modal().querySelector('.thumbnail-item')).toBeNull();
    });

    it('submits the media metadata without leaving the page and refreshes the library', async () => {
        await render();
        await open('cover_media_id');
        await choose('Mountain');
        const form = document.getElementById('filemanager-edit-form');
        form.querySelector('[name="title"]').value = 'Alps';

        form.querySelector('button[type="submit"]').click();
        await settle();

        const save = requests.find((sent) => sent.method === 'POST');
        expect(save.url).toBe('/admin/api/file-manager/edit/7');
        expect(save.body.get('title')).toBe('Alps');
        expect(gridRequests()).toHaveLength(2);
        expect(thumbnail('Mountain').classList).toContain('active');
    });

    it('shows the metadata save error in the sidebar', async () => {
        await render();
        saveResponse = () => Response.json({ status: 'KO', msg: 'Title is invalid' }, { status: 422 });
        await open('cover_media_id');
        await choose('Mountain');

        document.querySelector('#filemanager-edit-form button[type="submit"]').click();
        await settle();

        expect(document.getElementById('sidebar-content').textContent).toContain('Title is invalid');
    });

    it('removes a media from the grid from its card, keeping another selection', async () => {
        await render();
        await open('cover_media_id');

        deleteButton('Mountain').click();
        await settle();

        const deletion = requests.find((sent) => sent.method === 'DELETE');
        expect(deletion.url).toBe('/admin/api/file-manager/delete/7');
        expect(thumbnail('Mountain')).toBeUndefined();
        expect(thumbnail('Beach').querySelector('[aria-pressed]').getAttribute('aria-pressed')).toBe('true');
    });

    it('keeps a media in the grid and shows the error when the delete fails', async () => {
        await render();
        deleteResponse = () => Response.json({ status: 'KO', msg: 'Media in use' }, { status: 422 });
        await open('cover_media_id');

        await choose('Mountain');
        deleteButton('Mountain').click();
        await settle();

        expect(thumbnail('Mountain')).toBeDefined();
        expect(notifyError).toHaveBeenCalledWith('Media in use');
    });
    it.each([true, false])('allows only one deletion, then releases the controls after success=%s', async (success) => {
        let finish;
        deleteResponse = () => new Promise(resolve => { finish = resolve; });
        await render();
        await open('cover_media_id');
        await choose('Mountain');

        deleteButton('Mountain').click();
        await settle();
        deleteButton('Mountain').click();
        await settle();
        await click('Insert');
        await click('Reset selection');
        document.querySelector('#filemanager-edit-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        await settle();

        expect(requests.filter(sent => sent.method === 'DELETE')).toHaveLength(1);
        expect(requests.filter(sent => sent.method === 'POST')).toHaveLength(0);
        expect(button('Insert').getAttribute('aria-disabled')).toBe('true');
        expect(field('cover_media_id').value).toBe('5');
        expect(isOpen()).toBe(true);

        finish(Response.json({ status: success ? 'OK' : 'KO', msg: success ? 'Deleted' : 'Media in use' }));
        await settle();
        expect(button('Insert').getAttribute('aria-disabled')).toBeNull();
        expect(thumbnail('Mountain') !== undefined).toBe(!success);
        await click('Insert');
        expect(field('cover_media_id').value).toBe(success ? '' : '7');
    });

    it.each([true, false])('allows only one metadata save, then releases controls after success=%s', async (success) => {
        let finish;
        saveResponse = () => new Promise(resolve => { finish = resolve; });
        await render();
        await open('cover_media_id');
        await choose('Mountain');
        const form = document.querySelector('#filemanager-edit-form');
        const submit = () => form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        submit();
        submit();
        await settle();
        deleteButton('Mountain').click();
        await settle();
        await click('Insert');
        await choose('Beach');

        expect(requests.filter(sent => sent.method === 'POST')).toHaveLength(1);
        expect(requests.filter(sent => sent.method === 'DELETE')).toHaveLength(0);
        expect(form.querySelector('button').getAttribute('aria-disabled')).toBe('true');
        expect(field('cover_media_id').value).toBe('5');
        expect(thumbnail('Mountain').querySelector('[aria-pressed]').getAttribute('aria-pressed')).toBe('true');

        finish(Response.json({ status: success ? 'OK' : 'KO', msg: success ? 'Saved' : 'Title is invalid' }));
        await settle();
        expect(button('Insert').getAttribute('aria-disabled')).toBeNull();
        if (!success) expect(document.getElementById('sidebar-content').textContent).toContain('Title is invalid');
        await click('Insert');
        expect(field('cover_media_id').value).toBe('7');
    });

    it('stays open while an upload is in flight and permits retry after failure', async () => {
        await render();
        await open('image_media_id');
        const input = document.getElementById('file_manager_upload');
        Object.defineProperty(input, 'files', { value: [new File(['picture'], 'up.png', { type: 'image/png' })] });
        input.dispatchEvent(new Event('change'));
        await settle();
        await click('Close');
        expect(isOpen()).toBe(true);

        request.onerror();
        await settle();
        expect(modal().textContent).toContain('Upload failed.');
        input.dispatchEvent(new Event('change'));
        expect(uploads).toHaveLength(2);
        request.responseText = JSON.stringify({ status: 'OK', id: 17 });
        request.onload();
        await settle();
        await click('Insert');
        expect(field('image_media_id').value).toBe('17');
    });

    it('keeps the search across tab changes and refreshes with the uploaded file first and selected', async () => {
        await render();
        await open('cover_media_id');
        let search = modal().querySelector('input[name="searchText"]');
        search.value = 'mount';
        search.dispatchEvent(new Event('input'));
        await settle();
        modal().querySelector('[role=tab][aria-selected=true]').dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }));
        await settle();
        const input = document.getElementById('file_manager_upload');
        Object.defineProperty(input, 'files', { value: [new File(['picture'], 'up.png', { type: 'image/png' })] });
        input.dispatchEvent(new Event('change'));
        request.responseText = JSON.stringify({ status: 'OK', id: 17 });
        request.onload();
        await settle();

        search = modal().querySelector('input[name="searchText"]');
        expect(search.value).toBe('mount');
        expect(gridRequests().at(-1).url).toBe('/admin/api/file-manager/grid/17');
        expect(modal().querySelector('.thumbnail-item').textContent).toContain('Uploaded');
        expect(thumbnail('Uploaded').querySelector('[aria-pressed]').getAttribute('aria-pressed')).toBe('true');
        expect(thumbnail('Mountain')).toBeDefined();
        expect(thumbnail('Beach')).toBeUndefined();
        document.querySelector('#filemanager-edit-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        await settle();
        expect(search.value).toBe('mount');
        expect(thumbnail('Uploaded').classList).toContain('active');
    });

    it('offers a selecting role the library only, without upload, metadata edit or delete', async () => {
        await render({ canManage: false });
        await open('image_media_id');

        expect(modal().querySelectorAll('[role="tab"]')).toHaveLength(0);
        expect(modal().querySelector('#file_manager_upload')).toBeNull();
        expect(gridRequests()).toHaveLength(1);
        expect(deleteButton('Mountain')).toBeNull();

        await choose('Mountain');

        expect(document.querySelector('#filemanager-edit-form')).toBeNull();
        expect(requests.filter((sent) => sent.url.includes('file-manager/edit'))).toHaveLength(0);
        await click('Insert');
        expect(field('image_media_id').value).toBe('7');
    });

    it('opens no details dialog on mobile for a selecting role', async () => {
        vi.stubGlobal('matchMedia', vi.fn(query => ({ matches: query === '(max-width: 767px)', media: query, addEventListener: vi.fn(), removeEventListener: vi.fn() })));
        await render({ canManage: false });
        await open('cover_media_id');
        await choose('Mountain');

        expect(document.querySelector('.filemanager-details')).toBeNull();
        expect(button('Details')).toBeUndefined();
        await click('Insert');
        expect(field('cover_media_id').value).toBe('7');
    });

    it('opens the selected file in a mobile details dialog and inserts into the caller field', async () => {
        vi.stubGlobal('matchMedia', vi.fn(query => ({ matches: query === '(max-width: 767px)', media: query, addEventListener: vi.fn(), removeEventListener: vi.fn() })));
        await render();
        await open('cover_media_id');
        expect(document.querySelector('.filemanager-details')).toBeNull();
        await choose('Mountain');
        expect(document.querySelector('.filemanager-details[role="dialog"]')).not.toBeNull();
        document.querySelector('.filemanager-details [aria-label="Close"]').click();
        await settle();
        expect(document.querySelector('.filemanager-details')).toBeNull();
        await click('Details');
        expect(document.querySelector('.filemanager-details[role="dialog"]')).not.toBeNull();
        document.querySelector('.filemanager-details [aria-label="Close"]').click();
        await settle();
        await click('Insert');
        expect(field('cover_media_id').value).toBe('7');
        expect(isOpen()).toBe(false);
    });

    it('shows the inserted media in the caller field preview, and hides it once cleared', async () => {
        await render();
        field('cover_media_id').insertAdjacentHTML('afterend', '<div data-filemanager-preview="cover_media_id" style="display: none"><span data-saved-file-image="thumbnail"><admin-image-preview thumbnail="/beach.jpg"></admin-image-preview></span><span data-saved-file-icon hidden></span><div data-saved-file-name></div><span data-saved-file-image="view"></span><a data-saved-file-doc hidden></a></div>');
        const preview = document.querySelector('[data-filemanager-preview="cover_media_id"]');

        await open('cover_media_id');
        await choose('Mountain');
        await click('Insert');
        expect(preview.hidden).toBe(false);
        expect(preview.style.display).toBe('');
        const [thumbnail, view] = preview.querySelectorAll('admin-image-preview');
        expect(thumbnail.getAttribute('thumbnail')).toBe('/mountain.jpg');
        expect(thumbnail.getAttribute('src')).toBe('/media/mountain.jpg');
        expect(view.hasAttribute('thumbnail')).toBe(false);
        expect(view.getAttribute('src')).toBe('/media/mountain.jpg');
        expect(view.getAttribute('title')).toBe('Mountain');
        expect(preview.querySelector('[data-saved-file-icon]').hidden).toBe(true);
        expect(preview.querySelector('[data-saved-file-doc]').hidden).toBe(true);
        expect(preview.querySelector('[data-saved-file-name]').textContent).toBe('Mountain');

        await open('cover_media_id');
        await click('Reset selection');
        await click('Insert');
        expect(preview.hidden).toBe(true);
    });

    it('swaps the image previews for the document icon, name and View link when a document is inserted', async () => {
        await render();
        field('doc_media_id').insertAdjacentHTML('afterend', '<div data-filemanager-preview="doc_media_id"><span data-saved-file-image="thumbnail"><admin-image-preview thumbnail="/beach.jpg"></admin-image-preview></span><span data-saved-file-icon hidden></span><div data-saved-file-name>Beach</div><span data-saved-file-image="view"><admin-image-preview></admin-image-preview></span><a data-saved-file-doc hidden></a></div>');
        const preview = document.querySelector('[data-filemanager-preview="doc_media_id"]');

        await open('doc_media_id');
        await click('Insert');
        expect(preview.hidden).toBe(false);
        expect(preview.querySelector('[data-saved-file-doc]').getAttribute('href')).toBe('/docs/handbook.pdf');
        expect(preview.querySelector('[data-saved-file-doc]').hidden).toBe(false);
        expect(preview.querySelector('admin-image-preview')).toBeNull();
        expect(preview.querySelector('[data-saved-file-icon]').hidden).toBe(false);
        expect(preview.querySelector('[data-saved-file-name]').textContent).toBe('Handbook');
    });

    it('uses the document caller collection and inserts its document without altering an image field', async () => {
        await render();
        await open('doc_media_id');
        expect(gridRequests()[0].url).toBe('/admin/api/file-manager/grid/9?collection=docs');
        expect(thumbnail('Handbook').querySelector('img')).toBeNull();
        await click('Insert');
        expect(field('doc_media_id').value).toBe('9');
        expect(field('cover_media_id').value).toBe('5');
    });

    it('does not select an upload whose successful response lacks the media id', async () => {
        await render();
        await open('image_media_id');
        const input = document.getElementById('file_manager_upload');
        Object.defineProperty(input, 'files', { value: [new File(['picture'], 'up.png', { type: 'image/png' })] });
        input.dispatchEvent(new Event('change'));
        request.responseText = JSON.stringify({ status: 'OK', msg: 'Stored' });
        request.onload();
        await settle();
        expect(modal().textContent).toContain('Upload failed.');
        expect(field('image_media_id').value).toBe('');
        expect(gridRequests()).toHaveLength(0);
    });

    it('displays and searches filenames when the editorial title is empty', async () => {
        await render();
        await open('cover_media_id');
        const tile = modal().querySelector('img[src="/untitled.webp"]').closest('button');
        expect(tile.textContent).toContain('summer-photo.webp');
        expect(tile.getAttribute('aria-label')).toBe('summer-photo.webp');
        tile.click();
        await settle();
        expect(document.querySelector('.filemanager-details h3').textContent).toContain('summer-photo.webp');
        const search = modal().querySelector('input[name="searchText"]');
        search.value = 'summer-photo';
        search.dispatchEvent(new Event('input'));
        await settle();
        expect(thumbnail('summer-photo.webp')).toBeDefined();
        expect(thumbnail('Beach')).toBeUndefined();
        await click('Insert');
        expect(field('cover_media_id').value).toBe('11');
    });

    it.each([[0, 1], [1, 0]])('applies only the latest library refresh when they complete in order %s then %s', async (first, second) => {
        await render();
        await open('cover_media_id');
        await choose('Mountain');
        const refreshes = hold();
        gridResponse = refreshes.respond;

        await saveMetadata();
        await saveMetadata();
        expect(refreshes.held).toHaveLength(2);
        const titles = ['Alps', 'Dolomites'];
        refreshes.held[first](libraryRenamed(titles[first]));
        await settle();
        refreshes.held[second](libraryRenamed(titles[second]));
        await settle();

        expect(thumbnail('Dolomites').classList).toContain('active');
        expect(thumbnail('Alps')).toBeUndefined();
        expect(modal().querySelector('[role="status"]')).toBeNull();
    });

    it('keeps the grid and the selection when the current refresh fails, ignoring an older one that answers later', async () => {
        await render();
        await open('cover_media_id');
        await choose('Mountain');
        const refreshes = hold();
        gridResponse = refreshes.respond;

        await saveMetadata();
        await saveMetadata();
        refreshes.held[1](new Response('<html>Error</html>', { status: 500 }));
        await settle();

        expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
        expect(modal().querySelector('[role="status"]')).toBeNull();
        expect(thumbnail('Mountain').classList).toContain('active');
        expect(thumbnail('Uploaded')).toBeDefined();

        refreshes.held[0](libraryRenamed('Alps'));
        await settle();

        expect(thumbnail('Alps')).toBeUndefined();
        expect(thumbnail('Mountain').classList).toContain('active');
    });

    it('reports nothing for an older refresh that fails after the latest one applied', async () => {
        await render();
        await open('cover_media_id');
        await choose('Mountain');
        const refreshes = hold();
        gridResponse = refreshes.respond;

        await saveMetadata();
        await saveMetadata();
        refreshes.held[1](libraryRenamed('Alps'));
        await settle();
        refreshes.held[0](new Response('<html>Error</html>', { status: 500 }));
        await settle();

        expect(notifyError).not.toHaveBeenCalled();
        expect(thumbnail('Alps').classList).toContain('active');
    });

    it.each([
        ['library', () => { gridResponse = pending.respond; }, async () => open('cover_media_id')],
        ['metadata', () => { editResponse = pending.respond; }, async () => { await open('cover_media_id'); await choose('Mountain'); }],
    ])('voids the %s load still pending when the modal closes', async (_label, holdLoad, start) => {
        pending = hold();
        await render();
        holdLoad();
        await start();

        await click('Close');
        expect(isOpen()).toBe(false);
        pending.held.forEach((respond) => respond(new Response('<html>Error</html>', { status: 500 })));
        await settle();

        expect(notifyError).not.toHaveBeenCalled();
    });

});
