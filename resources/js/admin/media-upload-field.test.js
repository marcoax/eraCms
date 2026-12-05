import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import { notifyError } from '../components/composable/useNotifier';
import { initMediaUploadField } from './media-upload-field';
import i18n from './i18n/i18n';

// FilePond's DOM renderer relies on browser-only NamedNodeMap behaviour. Keep its
// public process boundary here; the transport and admin components run unchanged.
vi.mock('vue-filepond', () => ({
    default: () => defineComponent({
        props: { id: { type: String, required: true }, name: { type: String, required: true }, server: { type: Object, required: true } },
        setup(props, { expose }) {
            const process = (file) => props.server.process(props.name, file, {}, vi.fn(), vi.fn(), vi.fn(), vi.fn());
            expose({ addFiles: async (files) => files.forEach(process) });
            return () => h('input', {
                id: props.id,
                type: 'file',
                onChange: (event) => process(event.target.files[0]),
            });
        },
    }),
}));

vi.mock('../components/composable/useNotifier', async (importOriginal) => ({ ...await importOriginal(), notifyError: vi.fn() }));

let request;
let apps;

beforeEach(() => {
    i18n.global.locale.value = 'en';
    vi.stubGlobal('fetch', vi.fn(async () => new Response('<li id="refreshed">New media</li>', { headers: { 'Content-Type': 'text/html' } })));
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    vi.stubGlobal('XMLHttpRequest', vi.fn(function () {
        request = {
            upload: {}, status: 200, open: vi.fn(), setRequestHeader: vi.fn(), send: vi.fn(), abort: vi.fn(),
        };
        return request;
    }));
});

afterEach(() => {
    apps?.forEach((app) => app.unmount());
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    vi.clearAllMocks();
});

function render() {
    document.body.innerHTML = `<form>
        <input type="hidden" name="_token" value="csrf-token">
        <input type="radio" name="myImgType" value="" checked><input type="radio" name="myImgType" value="7">
        <input id="file_upload_media" type="file" data-admin-media-upload data-record-id="42" data-section="products"
            data-texts='${JSON.stringify({ drop: 'Drop files here or', browse: 'browse', extensions: ['png', 'pdf'], hint: '', photo: 'Take or add photos', error: 'Upload failed.' })}'>
        <ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images"><li id="existing-image">Existing image</li></ul>
        <ul id="simpleDocGallery" data-refresh-url="/admin/api/updateHtml/products/42/docs" data-sort-url="/admin/api/updateMediaSortList/products/42/docs"><li id="existing-document">Existing document</li></ul>
    </form>`;
    apps = initMediaUploadField();
    return document.querySelector('form');
}

function selectFile(input = document.getElementById('file_upload_media')) {
    Object.defineProperty(input, 'files', { configurable: true, value: [new File(['picture'], 'photo.png', { type: 'image/png' })] });
    input.dispatchEvent(new Event('change'));
}

describe('admin media upload field', () => {
    it.each(['images', 'docs'])('posts the record association and refreshes the %s gallery after a successful upload', async (mediaType) => {
        const form = render();
        await nextTick();
        form.querySelector('[name="myImgType"][value="7"]').checked = true;
        selectFile();

        expect(request.open).toHaveBeenCalledWith('POST', '/admin/api/uploadifiveMedia/products/42');
        const body = request.send.mock.calls[0][0];
        expect(body.get('Filedata').name).toBe('photo.png');
        expect(Object.fromEntries([...body.entries()].filter(([key]) => key !== 'Filedata'))).toEqual({
            myImgType: '7', _token: 'csrf-token',
        });

        request.responseText = JSON.stringify({ status: 'OK', data: mediaType });
        request.onload();

        await vi.waitFor(() => expect(document.querySelector(`#${mediaType === 'images' ? 'simpleGallery' : 'simpleDocGallery'} #refreshed`)).not.toBeNull());
        expect(notifyError).not.toHaveBeenCalled();
        expect(fetch).toHaveBeenCalledWith(`/admin/api/updateHtml/products/42/${mediaType}`, expect.objectContaining({ method: 'GET' }));
    });

    it('uploads the photos picked through the phone button like any other file', async () => {
        render();
        await nextTick();
        const photoInput = document.querySelector('input[type="file"][accept="image/*"]');
        expect(photoInput.closest('label').textContent.trim()).toBe('Take or add photos');

        selectFile(photoInput);
        await vi.waitFor(() => expect(request.open).toHaveBeenCalledWith('POST', '/admin/api/uploadifiveMedia/products/42'));
        expect(request.send.mock.calls[0][0].get('Filedata').name).toBe('photo.png');

        request.responseText = JSON.stringify({ status: 'OK', data: 'images' });
        request.onload();
        expect(photoInput.value).toBe('');
        await vi.waitFor(() => expect(document.querySelector('#simpleGallery #refreshed')).not.toBeNull());
    });

    it.each([
        ['HTTP 401', () => new Response('Unauthenticated', { status: 401 })],
        ['HTTP 500', () => new Response('Failed', { status: 500 })],
        ['a login redirect', () => {
            const response = new Response('<form>Login</form>', { headers: { 'Content-Type': 'text/html' } });
            Object.defineProperty(response, 'redirected', { value: true });
            return response;
        }],
    ])('reports %s once after a successful upload and keeps the gallery', async (_label, response) => {
        fetch.mockResolvedValueOnce(response());
        render();
        await nextTick();
        selectFile();
        request.responseText = JSON.stringify({ status: 'OK', data: 'images' });
        request.onload();

        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledExactlyOnceWith('Unable to refresh gallery.'));
        expect(document.getElementById('existing-image')).not.toBeNull();
        expect(document.querySelector('#simpleGallery form')).toBeNull();
        expect(document.getElementById('file_upload_media-error')).toBeNull();
    });

    it('displays the server error and leaves the galleries alone', async () => {
        render();
        await nextTick();
        selectFile();
        request.status = 422;
        request.responseText = JSON.stringify({ status: 'KO', msg: 'File type not allowed.' });
        request.onload();
        await nextTick();

        expect(document.getElementById('file_upload_media-error').textContent.trim()).toBe('File type not allowed.');
        expect(fetch).not.toHaveBeenCalled();
    });
});
