import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import AdminCropperPreview from './AdminCropperPreview.vue';
import { initCropperFields } from '../../admin/cropper-fields';

// FilePond's public boundary: a chosen file arrives through `addfile`.
vi.mock('vue-filepond', async () => {
    const { defineComponent, h } = await import('vue');
    return {
        default: () => defineComponent({
            props: { id: { type: String, required: true } },
            emits: ['addfile'],
            setup(props, { emit, expose }) {
                expose({ removeFile: () => {} });
                return () => h('input', { id: props.id, type: 'file', onChange: (event) => emit('addfile', null, { id: 'item', file: event.target.files[0] }) });
            },
        }),
    };
});

let app;
let croppers;

beforeEach(() => {
    croppers = {};
    vi.stubGlobal('Cropper', vi.fn(function (image) {
        const cropper = { destroy: vi.fn(), getCroppedCanvas: vi.fn(() => ({ toDataURL: () => 'data:image/png;base64,YWJj' })) };
        croppers[image.id] = cropper;
        return cropper;
    }));
    vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:photo');
    vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => {});
});

afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

async function render() {
    document.body.innerHTML = `<div id="app"><form>${['avatar', 'media'].map((key) => `
        <input id="cropper-upload-${key}" type="file" data-admin-cropper="${key}" data-config='{"cropper":{},"canvas":{"format":"png"}}' data-texts='{"drop":"Drop","browse":"browse","extensions":["png"],"hint":"","photo":"","error":"Failed"}'>
        <div id="cropper-toolbar-${key}">
            <admin-cropper-preview cropper-key="${key}" title="Preview ${key}" close-label="Close"><span aria-hidden="true">◉</span></admin-cropper-preview>
        </div>
        <img id="cropper-container-${key}">
        <input id="cropper-data-${key}" name="${key}" type="hidden">
        <input id="cropper-filename-${key}" type="hidden">
        <p id="cropper-error-${key}"></p>`).join('')}</form></div>`;
    app = createApp({ components: { AdminCropperPreview } });
    app.mount('#app');
    await nextTick();
    initCropperFields();
}

function choose(key) {
    const input = document.getElementById(`cropper-upload-${key}`);
    Object.defineProperty(input, 'files', { configurable: true, value: [new File(['pixels'], `${key}.png`, { type: 'image/png' })] });
    input.dispatchEvent(new Event('change'));
    document.getElementById(`cropper-container-${key}`).dispatchEvent(new Event('ready'));
}

async function open(key) {
    const trigger = document.getElementById(`cropper-preview-${key}`);
    trigger.focus();
    trigger.click();
    await vi.waitFor(() => expect(document.getElementById(`cropper-preview-modal-${key}`)).not.toBeNull());
}

it.each(['avatar', 'media'])('opens the %s preview with a fresh crop without submitting the form', async (key) => {
    await render();
    const submit = vi.fn((event) => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);
    choose(key);
    croppers[`cropper-container-${key}`].getCroppedCanvas.mockReturnValue({ toDataURL: () => 'data:image/png;base64,ZGVm' });

    await open(key);

    expect(document.getElementById(`cropper-preview-${key}`).getAttribute('aria-label')).toBe(`Preview ${key}`);
    const dialog = document.querySelector('[role="dialog"]');
    expect(dialog.id).toBe(`cropper-preview-modal-${key}`);
    expect(document.getElementById(dialog.getAttribute('aria-labelledby')).textContent).toBe(`Preview ${key}`);
    expect(document.getElementById(`cropper-preview-image-${key}`).getAttribute('src')).toBe('data:image/png;base64,ZGVm');
    expect(new FormData(document.querySelector('form')).get(key)).toBe('data:image/png;base64,ZGVm');
    expect(document.getElementById(`cropper-preview-modal-${key === 'avatar' ? 'media' : 'avatar'}`)).toBeNull();
    expect(submit).not.toHaveBeenCalled();
});

it.each(['button', 'Escape', 'outside'])('closes with %s, preserves the crop and restores a fresh preview on reopen', async (method) => {
    await render();
    choose('media');
    await open('media');
    const cropper = croppers['cropper-container-media'];

    if (method === 'button') {
        document.querySelector('[role="dialog"] [aria-label="Close"]').click();
    } else if (method === 'Escape') {
        document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    } else {
        const overlay = document.querySelector('[data-slot="dialog-overlay"]');
        overlay.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, pointerType: 'mouse', button: 0 }));
        overlay.click();
    }

    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
    await vi.waitFor(() => expect(document.activeElement).toBe(document.getElementById('cropper-preview-media')));
    expect(document.getElementById('cropper-preview-image-media')).toBeNull();
    expect(document.getElementById('cropper-data-media').value).toBe('data:image/png;base64,YWJj');
    expect(document.getElementById('cropper-filename-media').value).toBe('media.png');
    expect(cropper.destroy).not.toHaveBeenCalled();
    expect(URL.revokeObjectURL).not.toHaveBeenCalled();
    cropper.getCroppedCanvas.mockReturnValue({ toDataURL: () => 'data:image/png;base64,ZGVm' });

    await open('media');

    expect(document.getElementById('cropper-preview-image-media').getAttribute('src')).toBe('data:image/png;base64,ZGVm');
    expect(window.Cropper).toHaveBeenCalledOnce();
});

it('opens without a selected image and does not resurrect a crop after a form reset', async () => {
    await render();
    await open('avatar');
    expect(document.getElementById('cropper-preview-image-avatar').hasAttribute('src')).toBe(false);
    document.querySelector('[role="dialog"] [aria-label="Close"]').click();
    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
    choose('avatar');
    await open('avatar');
    document.querySelector('[role="dialog"] [aria-label="Close"]').click();
    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());

    document.querySelector('form').reset();
    await vi.waitFor(() => expect(document.getElementById('cropper-data-avatar').value).toBe(''));
    await open('avatar');

    expect(document.getElementById('cropper-preview-image-avatar').hasAttribute('src')).toBe(false);
});
