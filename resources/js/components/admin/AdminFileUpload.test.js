import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick, onMounted } from 'vue';
import AdminFileUpload from './AdminFileUpload.vue';

// FilePond's DOM renderer relies on browser-only NamedNodeMap behaviour. Keep its public
// boundary here: the idle label, `addfile`, the process call and `processfiles` once the queue is done.
vi.mock('vue-filepond', () => ({
    default: () => defineComponent({
        props: {
            id: { type: String, required: true }, name: { type: String, required: true }, server: { type: Object, default: null },
            labelIdle: { type: String, default: '' }, acceptedFileTypes: { type: Array, default: undefined },
            maxParallelUploads: { type: Number, default: 2 },
        },
        emits: ['processfiles', 'addfile', 'init'],
        setup(props, { emit, expose }) {
            expose({ removeFile: (id) => removedFiles.push(id) });
            onMounted(() => emit('init'));
            const upload = (files) => {
                let pending = files.length;
                files.forEach((file) => props.server.process(props.name, file, {}, () => --pending || emit('processfiles'), vi.fn(), vi.fn(), vi.fn()));
            };
            // Like FilePond, the id goes on the wrapper; the file input is named by the drop text.
            return () => h('div', { id: props.id, 'data-accept': props.acceptedFileTypes?.join(',') ?? 'unset', 'data-max-parallel-uploads': props.maxParallelUploads }, [
                h('label', { id: 'filepond--drop-label-1', for: 'filepond--browser-1', innerHTML: props.labelIdle }),
                h('input', { id: 'filepond--browser-1', type: 'file', 'aria-labelledby': 'filepond--drop-label-1', onChange: (event) => {
                    const files = Array.from(event.target.files);
                    files.forEach((file) => emit('addfile', null, { id: `item-${file.name}`, file }));
                    if (props.server) upload(files);
                } }),
            ]);
        },
    }),
}));

const texts = { drop: 'Drop files here or', browse: 'browse', extensions: ['png', 'pdf'], hint: '', photo: 'Take or add photos', error: 'Upload failed.' };
let requests;
let removedFiles;
let app;
let events;

beforeEach(() => {
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-token">';
    requests = [];
    removedFiles = [];
    vi.stubGlobal('XMLHttpRequest', vi.fn(function () {
        const request = { upload: {}, status: 200, open: vi.fn(), setRequestHeader: vi.fn(), send: vi.fn(), abort: vi.fn() };
        requests.push(request);
        return request;
    }));
});

afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

function render(props = {}) {
    events = { uploaded: [], processed: 0, busy: [] };
    document.body.innerHTML = '<div id="upload"></div>';
    app = createApp(AdminFileUpload, {
        id: 'file_upload', target: 'library', texts, multiple: true,
        onUploaded: (id) => events.uploaded.push(id),
        onProcessed: () => events.processed++,
        onBusy: (busy) => events.busy.push(busy),
        ...props,
    });
    app.mount('#upload');
}

function selectFiles(names, input = document.querySelector('#file_upload input[type="file"]')) {
    Object.defineProperty(input, 'files', { configurable: true, value: names.map((name) => new File(['data'], name, { type: 'image/png' })) });
    input.dispatchEvent(new Event('change'));
}

function respond(request, response, status = 200) {
    request.status = status;
    request.responseText = JSON.stringify(response);
    request.onload();
}

describe('admin file upload to the server', () => {
    it('draws the dropzone from the texts, as literal text', () => {
        render({ texts: { ...texts, drop: 'Drop <img src=x onerror=alert(1)>', hint: 'Max <b>2 MB</b>' } });

        const label = document.querySelector('#file_upload label');
        expect(label.querySelector('.media-dropzone-label')).not.toBeNull();
        expect(label.textContent.replace(/\s+/g, ' ').trim()).toBe('Drop <img src=x onerror=alert(1)> browse png · pdf Max <b>2 MB</b>');
        expect(label.querySelector('.filepond--label-action').textContent).toBe('browse');
        expect(label.querySelector('b, img')).toBeNull();
    });

    it('offers the phone photo button only when the texts carry its label', () => {
        render();
        expect(document.querySelector('input[accept="image/*"]').closest('label').textContent.trim()).toBe('Take or add photos');

        app.unmount();
        render({ texts: { ...texts, photo: '' } });
        expect(document.querySelector('input[accept="image/*"]')).toBeNull();
    });

    it('hands FilePond the accepted MIME types', () => {
        render({ accept: 'image/png,image/avif' });

        expect(document.querySelector('[data-accept]').dataset.accept).toBe('image/png,image/avif');
    });

    it('leaves the accepted types unset without an accept list, since an empty array makes FilePond reject every file', () => {
        render();

        expect(document.querySelector('[data-accept]').dataset.accept).toBe('unset');
    });

    it('uploads one file at a time so same-named files cannot overwrite each other', () => {
        render();

        expect(document.querySelector('[data-max-parallel-uploads]').dataset.maxParallelUploads).toBe('1');
    });

    it('preserves the stored filename and response URL for a quick modal upload', () => {
        const onUploaded = vi.fn();
        const response = { status: 'OK', data: { file_name: 'stored.png', url: '/media/images/new-folder/stored.png' } };
        render({ target: 'modal', context: { model: 'Social', key: 'image' }, name: 'filePond', onUploaded });

        selectFiles(['one.png']);
        respond(requests[0], response);

        expect(onUploaded).toHaveBeenCalledWith('stored.png', response);
    });

    it('reports each uploaded id, then the processed queue, and is busy until every request settles', async () => {
        render();
        selectFiles(['one.png', 'two.png']);
        await nextTick();

        expect(requests).toHaveLength(2);
        expect(requests[0].open).toHaveBeenCalledWith('POST', '/admin/api/filemanager/upload');
        expect(requests[0].send.mock.calls[0][0].get('Filedata').name).toBe('one.png');
        expect(events.busy).toEqual([true]);

        respond(requests[0], { status: 'OK', id: 16 });
        await nextTick();
        expect(events).toMatchObject({ uploaded: ['16'], processed: 0, busy: [true] });

        respond(requests[1], { status: 'OK', id: 17 });
        await nextTick();
        expect(events).toEqual({ uploaded: ['16', '17'], processed: 1, busy: [true, false] });
    });

    it('displays the server error and stops being busy', async () => {
        render();
        selectFiles(['bad.exe']);
        await nextTick();
        respond(requests[0], { message: 'The file must be an image.' }, 422);
        await nextTick();

        expect(document.getElementById('file_upload-error').textContent.trim()).toBe('The file must be an image.');
        expect(events).toEqual({ uploaded: [], processed: 0, busy: [true, false] });
    });

    it('falls back to the texts error when the response has no media id', async () => {
        render();
        selectFiles(['one.png']);
        respond(requests[0], { status: 'OK' });
        await nextTick();

        expect(document.getElementById('file_upload-error').textContent.trim()).toBe('Upload failed.');
        expect(events.uploaded).toEqual([]);
    });
});

describe('admin file upload to the cropper', () => {
    it('hands the chosen file over, sends nothing and empties the dropzone, under the crop icon', () => {
        const selected = [];
        render({ target: undefined, destination: 'cropper', multiple: false, onSelected: (file) => selected.push(file) });

        selectFiles(['photo.png']);

        expect(selected.map((file) => file.name)).toEqual(['photo.png']);
        expect(requests).toEqual([]);
        expect(removedFiles).toEqual(['item-photo.png']);
        expect(document.querySelector('#file_upload label .fa-crop-simple')).not.toBeNull();
    });
});

describe('admin file upload naming', () => {
    it('names its file input after the field label and describes it with the help and the drop text', () => {
        render({ inputAttributes: { 'aria-labelledby': 'field-image-label', 'aria-describedby': 'field-image-help', 'aria-required': 'true' } });

        const input = document.querySelector('#file_upload input[type="file"]');
        expect(input.getAttribute('aria-labelledby')).toBe('field-image-label');
        expect(input.getAttribute('aria-describedby')).toBe('field-image-help filepond--drop-label-1');
        expect(input.getAttribute('aria-required')).toBe('true');
        expect(document.getElementById('file_upload').hasAttribute('aria-labelledby')).toBe(false);
    });
});
