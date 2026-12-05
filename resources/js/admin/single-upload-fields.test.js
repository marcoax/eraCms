import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import { initSingleUploadFields } from './single-upload-fields';

// FilePond's DOM renderer relies on browser-only NamedNodeMap behaviour. Keep its
// public process boundary here; the transport and admin components run unchanged.
vi.mock('vue-filepond', () => ({
    default: () => defineComponent({
        props: {
            id: { type: String, required: true }, name: { type: String, required: true }, server: { type: Object, default: null },
            storeAsFile: { type: Boolean, default: false }, labelIdle: { type: String, default: '' },
            acceptedFileTypes: { type: Array, default: undefined },
        },
        setup(props) {
            return () => h('div', { 'data-name': props.name, 'data-store-as-file': props.storeAsFile, 'data-server': props.server !== null }, [
                h('label', { for: props.id, innerHTML: props.labelIdle }),
                h('input', {
                    id: props.id,
                    type: 'file',
                    accept: props.acceptedFileTypes?.join(','),
                    onChange: (event) => props.server?.process(props.name, event.target.files[0], {}, vi.fn(), vi.fn(), vi.fn(), vi.fn()),
                }),
            ]);
        },
    }),
}));

let request;
let apps;
const texts = JSON.stringify({ drop: 'Drop files here or', browse: 'browse', extensions: ['png'], hint: '', photo: '', error: 'Upload failed.' });

beforeEach(() => {
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    vi.stubGlobal('_CURSECTION', 'product_variants');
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
});

function render(destination = 'server', accept = '') {
    document.body.innerHTML = `<form>
        <input type="hidden" name="_token" value="csrf-token">
        <input type="hidden" name="image" value="original.png">
        <input type="hidden" name="document" value="original.pdf">
        <select name="myImgType"><option value="7" selected>Gallery</option></select>
        <input type="file" data-admin-single-upload data-destination="${destination}" data-key="image" data-model="ProductVariant" data-record-id="42"
            accept="${accept}"
            data-texts='${texts}'>
        <input type="file" data-admin-single-upload data-key="document" data-model="ProductVariant" data-record-id="42"
            data-texts='${texts}'>
    </form>`;
    apps = initSingleUploadFields();
    return document.querySelector('form');
}

function selectFile(id = 'file_upload_image') {
    const input = document.getElementById(id);
    Object.defineProperty(input, 'files', { configurable: true, value: [new File(['document'], 'photo.txt', { type: 'text/plain' })] });
    input.dispatchEvent(new Event('change'));
}

describe('admin single upload fields', () => {
    it.each(['server', 'form'])('preserves the field accept restriction for the %s destination', async (destination) => {
        render(destination, 'image/webp');
        await nextTick();

        expect(document.getElementById('file_upload_image').accept).toBe('image/webp');
        expect(document.getElementById('file_upload_document').accept).toBe('');
    });

    it('updates only the matching form field after a successful FilePond upload', async () => {
        const form = render();
        await nextTick();
        selectFile();
        await vi.waitFor(() => expect(request?.send).toHaveBeenCalled());
        expect(new FormData(form).get('image')).toBe('original.png');

        request.responseText = JSON.stringify({ status: 'OK', data: { fullName: 'uploaded.png' } });
        request.onload();
        await nextTick();

        expect(new FormData(form).get('image')).toBe('uploaded.png');
        expect(new FormData(form).get('document')).toBe('original.pdf');
        expect(request.open).toHaveBeenCalledWith('POST', '/admin/api/uploadifiveSingle/ProductVariant/42?section=product_variants');
        expect(request.send.mock.calls[0][0].get('key')).toBe('image');
    });
    it('preserves the previous filename and displays the server error, then accepts a retry', async () => {
        const form = render();
        selectFile();
        request.status = 422;
        request.responseText = JSON.stringify({ status: 'KO', msg: '<b>Invalid file</b>' });
        request.onload();
        await nextTick();

        expect(new FormData(form).get('image')).toBe('original.png');
        const error = document.getElementById('file_upload_image-error');
        expect(error.textContent.trim()).toBe('<b>Invalid file</b>');
        expect(error.querySelector('b')).toBeNull();

        form.querySelector('[name="myImgType"]').value = '7';
        form.querySelector('[name="_token"]').value = 'new-token';
        selectFile();
        expect(request.send.mock.calls[0][0].get('_token')).toBe('new-token');
        request.responseText = JSON.stringify({ status: 'OK', data: { fullName: 'retry.png' } });
        request.onload();
        await nextTick();

        expect(new FormData(form).get('image')).toBe('retry.png');
        expect(document.getElementById('file_upload_image-error')).toBeNull();
    });
    it('leaves a form-destination file to the form submit, under the field name', async () => {
        const form = render('form');
        await nextTick();
        selectFile();

        const pond = document.getElementById('file_upload_image').parentElement;
        expect(pond.dataset.name).toBe('image');
        expect(pond.dataset.storeAsFile).toBe('true');
        expect(pond.dataset.server).toBe('false');
        expect(XMLHttpRequest).not.toHaveBeenCalled();
        expect(new FormData(form).get('image')).toBe('original.png');
    });
});
