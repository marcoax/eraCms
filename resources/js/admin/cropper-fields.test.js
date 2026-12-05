import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import { initCropperFields } from './cropper-fields';
import { cleanupAdminFields } from './admin-fields';
import { refreshMediaGallery } from './media-gallery';

vi.mock('./media-gallery', () => ({ initMediaGalleries: vi.fn(), refreshMediaGallery: vi.fn(async () => {}) }));

// FilePond's public boundary: `addfile` with its type validation error, `removeFile`, `addFiles` and `disabled`.
vi.mock('vue-filepond', () => ({
    default: () => defineComponent({
        props: { id: { type: String, required: true }, acceptedFileTypes: { type: Array, default: undefined }, disabled: Boolean },
        emits: ['addfile', 'error'],
        setup(props, { emit, expose }) {
            const add = (files) => files.forEach((file, index) => {
                const error = props.acceptedFileTypes && !props.acceptedFileTypes.includes(file.type) ? { main: 'File is of invalid type' } : null;
                if (error) emit('error', error);
                emit('addfile', error, { id: `item-${index}`, file });
            });
            expose({ addFiles: async (files) => add(files), removeFile: vi.fn() });
            return () => h('div', [h('input', { id: props.id, type: 'file', disabled: props.disabled, onChange: (event) => add(Array.from(event.target.files).slice(0, 1)) })]);
        },
    }),
}));

let cropper;
let uploadRequest;
let completeUpload;

beforeEach(() => {
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    vi.stubGlobal('_CURSECTION', 'products');
    vi.stubGlobal('Cropper', vi.fn(function (_image, options) {
        cropper = { options, destroy: vi.fn(), zoom: vi.fn(), getCroppedCanvas: vi.fn(() => ({ toDataURL: vi.fn(() => 'data:image/png;base64,YWJj') })) };
        return cropper;
    }));
    completeUpload = true;
    vi.stubGlobal('fetch', vi.fn());
    vi.stubGlobal('XMLHttpRequest', vi.fn(function () {
        uploadRequest = {
            upload: {}, status: 200, responseText: JSON.stringify({ status: 'OK', data: 'images' }),
            open: vi.fn(), setRequestHeader: vi.fn(), getResponseHeader: vi.fn(() => 'application/json'),
            send: vi.fn(() => queueMicrotask(() => { if (completeUpload) uploadRequest.onload(); })),
        };
        return uploadRequest;
    }));
    vi.stubGlobal('URL', { createObjectURL: vi.fn(() => 'blob:photo'), revokeObjectURL: vi.fn() });
    document.head.innerHTML = '<meta name="csrf-token" content="csrf">';
});

afterEach(() => {
    cleanupAdminFields(document);
    document.body.innerHTML = '';
    document.head.innerHTML = '';
    vi.unstubAllGlobals();
    vi.clearAllMocks();
});

function render(key = 'media') {
    document.body.innerHTML = `<form>
        <input id="itemId" value="42"><input type="radio" name="myImgType" value=""><input type="radio" name="myImgType" value="7" checked>
        <input id="cropper-upload-${key}" type="file" accept="image/png,image/jpeg" data-admin-cropper="${key}"
            data-config='{"cropper":{"aspectRatio":1.5,"viewMode":0,"dragMode":"move"},"canvas":{"format":"png","width":300,"height":200,"fillColor":"#fff"}}'
            data-texts='{"drop":"Drop","browse":"browse","extensions":["png","jpg"],"hint":"","photo":"Take photos","error":"Upload failed."}'>
        <p id="cropper-error-${key}" role="alert"></p>
        <div id="cropper-toolbar-${key}">
            <button id="cropper-zoom-in-${key}" type="button"></button><button id="cropper-preview-${key}" type="button"></button>
            ${key === 'media' ? '<button id="cropper-save-media" type="button"></button>' : ''}
        </div><img id="cropper-container-${key}">
        <input id="cropper-data-${key}"><input id="cropper-filename-${key}">
        <div id="cropper-preview-modal-${key}"><img id="cropper-preview-image-${key}"></div>
        ${key === 'media' ? `<div id="cropper-upload-status-media" data-uploading-caption="Uploading…" data-saving-caption="Saving…" hidden>
            <span data-cropper-upload-filename></span><progress max="100" value="0"></progress><span data-cropper-progress-caption></span>
        </div>` : ''}
    </form>`;
    initCropperFields();
    return document.getElementById(`cropper-upload-${key}`);
}

/** Picks files through the dropzone's own input (FilePond), or through the phone photo button with `photo`. */
function choose(input, type = 'image/png', { photo = false, files = [new File(['pixels'], 'photo.png', { type })] } = {}) {
    const picker = photo ? document.querySelector('input[accept="image/*"]') : document.getElementById(input.id);
    Object.defineProperty(picker, 'files', { configurable: true, value: files });
    picker.dispatchEvent(new Event('change'));
}

describe('admin cropper fields', () => {
    it('releases the cropper, object URL, timers and listeners before its fragment is removed', async () => {
        vi.useFakeTimers();
        try {
            const input = render();
            choose(input);
            const image = document.getElementById('cropper-container-media');
            document.getElementById('cropper-zoom-in-media').click();
            cleanupAdminFields(document);
            cleanupAdminFields(document);
            image.dispatchEvent(new Event('ready'));
            document.getElementById('cropper-save-media').click();
            await vi.runAllTimersAsync();

            expect(cropper.destroy).toHaveBeenCalledOnce();
            expect(URL.revokeObjectURL).toHaveBeenCalledExactlyOnceWith('blob:photo');
            expect(cropper.getCroppedCanvas).not.toHaveBeenCalled();
            expect(XMLHttpRequest).not.toHaveBeenCalled();
            expect(document.querySelector('.media-dropzone')).toBeNull();
        } finally {
            vi.useRealTimers();
        }
    });
    it('draws the shared dropzone with the crop icon and hands only the chosen image to the cropper', async () => {
        const input = render();
        expect(document.querySelector('.media-dropzone')).not.toBeNull();
        const file = new File(['pixels'], 'dropped.png', { type: 'image/png' });
        choose(input, 'image/png', { files: [file, new File(['pixels'], 'other.png', { type: 'image/png' })] });
        expect(URL.createObjectURL).toHaveBeenCalledWith(file);
        expect(window.Cropper).toHaveBeenCalledOnce();
        expect(XMLHttpRequest).not.toHaveBeenCalled();
        document.getElementById('cropper-save-media').click();
        await vi.waitFor(() => expect(refreshMediaGallery).toHaveBeenCalled());
        expect(new URLSearchParams(uploadRequest.send.mock.calls[0][0]).get('filename')).toBe('dropped.png');
    });

    it('hands the phone photo to the cropper', () => {
        const input = render();
        const photo = new File(['pixels'], 'camera.jpg', { type: 'image/jpeg' });
        choose(input, 'image/jpeg', { photo: true, files: [photo] });
        expect(URL.createObjectURL).toHaveBeenCalledWith(photo);
        expect(document.getElementById('cropper-toolbar-media').hidden).toBe(false);
    });

    it('rejects a non-image through the dropzone validation without reaching the cropper', async () => {
        const input = render();
        choose(input, 'text/plain');
        await nextTick();
        expect(document.getElementById('cropper-upload-media-error').textContent.trim()).toBe('File is of invalid type');
        expect(window.Cropper).not.toHaveBeenCalled();
        expect(XMLHttpRequest).not.toHaveBeenCalled();
    });

    it('shows transfer progress and keeps the selected image locked until saving and gallery refresh finish', async () => {
        completeUpload = false;
        const input = render();
        choose(input);
        const save = document.getElementById('cropper-save-media');
        const status = document.getElementById('cropper-upload-status-media');
        const progress = status.querySelector('progress');
        const caption = status.querySelector('[data-cropper-progress-caption]');
        let finishRefresh;
        refreshMediaGallery.mockImplementationOnce(() => new Promise((resolve) => { finishRefresh = resolve; }));
        save.click();
        expect(status.hidden).toBe(false);
        expect(status.querySelector('[data-cropper-upload-filename]').textContent).toBe('photo.png');
        await nextTick();
        expect(input.disabled).toBe(true);
        expect(document.getElementById('cropper-zoom-in-media').disabled).toBe(true);
        expect(document.getElementById('cropper-preview-media').disabled).toBe(true);
        uploadRequest.upload.onprogress({ lengthComputable: true, loaded: 25, total: 100 });
        expect(progress.value).toBe(25);
        expect(caption.textContent).toBe('Uploading… 25%');
        uploadRequest.upload.onprogress({ lengthComputable: false, loaded: 25, total: 0 });
        expect(progress.hasAttribute('value')).toBe(false);
        uploadRequest.upload.onprogress({ lengthComputable: true, loaded: 100, total: 100 });
        expect(progress.value).toBe(100);
        expect(caption.textContent).toBe('Saving…');
        expect(save.disabled).toBe(true);
        choose(input, 'image/png', { photo: true });
        save.click();
        expect(window.Cropper).toHaveBeenCalledOnce();
        expect(XMLHttpRequest).toHaveBeenCalledOnce();

        uploadRequest.onload();
        await vi.waitFor(() => expect(finishRefresh).toBeTypeOf('function'));
        expect(status.hidden).toBe(false);
        expect(input.disabled).toBe(true);
        finishRefresh();
        await vi.waitFor(() => expect(status.hidden).toBe(true));
        await nextTick();
        expect(input.disabled).toBe(false);
        expect(save.disabled).toBe(false);
        expect(document.getElementById('cropper-zoom-in-media').disabled).toBe(false);
    });

    it('hides progress and unlocks the retained image after a transport failure so it can be retried', async () => {
        completeUpload = false;
        const input = render();
        choose(input);
        const save = document.getElementById('cropper-save-media');
        const status = document.getElementById('cropper-upload-status-media');
        save.click();
        uploadRequest.upload.onprogress({ lengthComputable: true, loaded: 60, total: 100 });
        uploadRequest.onerror();
        await vi.waitFor(() => expect(status.hidden).toBe(true));
        expect(document.getElementById('cropper-error-media').textContent).toBe('Something went wrong');
        expect(document.getElementById('cropper-toolbar-media').hidden).toBe(false);
        await nextTick();
        expect(input.disabled).toBe(false);
        expect(save.disabled).toBe(false);
        completeUpload = true;
        save.click();
        expect(status.querySelector('progress').value).toBe(0);
        await vi.waitFor(() => expect(refreshMediaGallery).toHaveBeenCalled());
        expect(new URLSearchParams(uploadRequest.send.mock.calls[0][0]).get('filename')).toBe('photo.png');
    });

    it.each(['avatar', 'media'])('shows the %s actions only while a valid image is selected', async (key) => {
        const input = render(key);
        const toolbar = document.getElementById(`cropper-toolbar-${key}`);
        expect(toolbar.hidden).toBe(true);

        choose(input, 'text/plain');
        expect(toolbar.hidden).toBe(true);

        choose(input);
        expect(toolbar.hidden).toBe(false);

        choose(input, 'image/png', { photo: true, files: [] });
        expect(toolbar.hidden).toBe(false);
        expect(window.Cropper).toHaveBeenCalledOnce();

        document.querySelector('form').dispatchEvent(new Event('reset'));
        await vi.waitFor(() => expect(toolbar.hidden).toBe(true));
    });

    it('preserves canvas options, hidden field values, zoom and preview for a form field', async () => {
        const input = render('avatar');
        choose(input);
        expect(cropper.options.aspectRatio).toBe(1.5);
        document.getElementById('cropper-container-avatar').dispatchEvent(new Event('ready'));
        expect(cropper.getCroppedCanvas).toHaveBeenCalledWith(expect.objectContaining({ format: 'png', width: 300, height: 200, fillColor: '#fff' }));
        expect(document.getElementById('cropper-data-avatar').value).toBe('data:image/png;base64,YWJj');
        expect(document.getElementById('cropper-filename-avatar').value).toBe('photo.png');
        document.getElementById('cropper-zoom-in-avatar').click();
        expect(cropper.zoom).toHaveBeenCalledWith(0.1);
        document.getElementById('cropper-preview-avatar').dispatchEvent(new Event('cropper-preview'));
        expect(document.getElementById('cropper-data-avatar').value).toBe('data:image/png;base64,YWJj');
        document.querySelector('form').dispatchEvent(new Event('reset'));
        await vi.waitFor(() => expect(document.getElementById('cropper-data-avatar').value).toBe(''));
        expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:photo');
    });

    it('posts the existing media payload, refreshes the gallery, and clears selected state', async () => {
        const input = render();
        choose(input);
        document.getElementById('cropper-save-media').click();
        await vi.waitFor(() => expect(refreshMediaGallery).toHaveBeenCalledWith('images'));
        expect(uploadRequest.open).toHaveBeenCalledWith('POST', '/admin/api/cropperMedia/products/42');
        expect(Object.fromEntries(new URLSearchParams(uploadRequest.send.mock.calls[0][0]))).toEqual({
            image: 'data:image/png;base64,YWJj', filename: 'photo.png', myImgType: '7',
        });
        expect(uploadRequest.setRequestHeader).toHaveBeenCalledWith('X-CSRF-TOKEN', 'csrf');
        expect(document.getElementById('cropper-data-media').value).toBe('');
        expect(document.getElementById('cropper-toolbar-media').hidden).toBe(true);
        expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:photo');
    });

    it('displays save errors without clearing a valid selection', async () => {
        const input = render();
        choose(input);
        completeUpload = false;
        document.getElementById('cropper-save-media').click();
        uploadRequest.status = 422;
        uploadRequest.responseText = JSON.stringify({ status: 'KO', msg: 'Upload failed.' });
        uploadRequest.onload();
        await vi.waitFor(() => expect(document.getElementById('cropper-error-media').textContent).toBe('Upload failed.'));
        expect(document.getElementById('cropper-toolbar-media').hidden).toBe(false);
        expect(refreshMediaGallery).not.toHaveBeenCalled();
    });

    it('retains the image and reports a gallery refresh failure', async () => {
        const input = render();
        choose(input);
        refreshMediaGallery.mockRejectedValueOnce(new Error('Unable to refresh gallery.'));
        document.getElementById('cropper-save-media').click();
        await vi.waitFor(() => expect(document.getElementById('cropper-error-media').textContent).toBe('Unable to refresh gallery.'));
        expect(document.getElementById('cropper-toolbar-media').hidden).toBe(false);
    });
});
