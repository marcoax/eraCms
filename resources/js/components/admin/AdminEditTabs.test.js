import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import AdminEditTabs from './AdminEditTabs.vue';
import { TabsList, TabsTrigger, TabsContent } from './ui/tabs';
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
beforeEach(() => {
    history.replaceState({ preserved: true }, '', '/admin/edit/1?return=list');
});
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

async function render(hash = '', mediaFields = '<input type="file" name="image">') {
    history.replaceState(history.state, '', `/admin/edit/1?return=list${hash}`);
    document.body.innerHTML = `<div id="app"><form>
        <admin-edit-tabs data-admin-edit>
            <tabs-list>
                <tabs-trigger value="content_tab">Content</tabs-trigger>
                <tabs-trigger value="seo_tab">SEO</tabs-trigger>
                <tabs-trigger value="media_tab">Media</tabs-trigger>
            </tabs-list>
            <tabs-content value="content_tab" force-mount><input name="title" value="Original"></tabs-content>
            <tabs-content value="seo_tab" force-mount><textarea name="seo">Description</textarea></tabs-content>
            <tabs-content value="media_tab" force-mount>${mediaFields}</tabs-content>
            <tabs-content value="unavailable_tab" force-mount>Without trigger</tabs-content>
        </admin-edit-tabs>
    </form></div>`;
    app = createApp({ components: { AdminEditTabs, TabsList, TabsTrigger, TabsContent } });
    app.mount('#app');
    await nextTick();
    await nextTick();
}

const tab = (value) => document.querySelector(`[role="tab"][data-tab-value="${value}"]`);
const panel = (value) => document.querySelector(`[role="tabpanel"][data-tab-value="${value}"]`);
const selected = () => document.querySelector('[role="tab"][aria-selected="true"]');
function clickTab(value) {
    tab(value).dispatchEvent(new MouseEvent('mousedown', { button: 0, bubbles: true }));
    tab(value).click();
}

it('activates a hash tab on load without adding a history entry', async () => {
    await render('#seo_tab');

    expect(selected()).toBe(tab('seo_tab'));
    expect(panel('seo_tab').dataset.state).toBe('active');
    expect(panel('content_tab').dataset.state).toBe('inactive');
    expect(panel('seo_tab').getAttribute('aria-labelledby')).toBe(tab('seo_tab').id);
    expect(tab('seo_tab').getAttribute('aria-controls')).toBe(panel('seo_tab').id);
    expect(location.hash).toBe('#seo_tab');
});

it.each(['', '#missing_tab', '#unavailable_tab', '#%invalid['])('keeps Content selected for an unavailable hash %s', async (hash) => {
    await render(hash);

    expect(selected()).toBe(tab('content_tab'));
    expect(location.hash).toBe(hash);
});

it('replaces the hash on click, preserving path, query and history state without submitting the form', async () => {
    await render();
    const replace = vi.spyOn(history, 'replaceState');
    const submit = vi.fn((event) => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);

    clickTab('media_tab');
    await nextTick();

    expect(selected()).toBe(tab('media_tab'));
    expect(replace).toHaveBeenCalledOnce();
    expect(location.pathname + location.search + location.hash).toBe('/admin/edit/1?return=list#media_tab');
    expect(history.state).toEqual({ preserved: true });
    expect(submit).not.toHaveBeenCalled();
});

it('keeps every panel and its edited fields mounted across tab changes', async () => {
    await render();
    const title = document.querySelector('[name="title"]');
    const seo = document.querySelector('[name="seo"]');
    const file = document.querySelector('[type="file"]');
    title.value = 'Unsaved title';
    seo.value = 'Unsaved SEO';

    clickTab('seo_tab');
    await nextTick();
    expect(panel('content_tab').dataset.state).toBe('inactive');
    clickTab('media_tab');
    await nextTick();
    expect(panel('media_tab').dataset.state).toBe('active');
    clickTab('content_tab');
    await nextTick();

    expect(document.querySelector('[name="title"]')).toBe(title);
    expect(document.querySelector('[name="seo"]')).toBe(seo);
    expect(document.querySelector('[type="file"]')).toBe(file);
    expect(new FormData(document.querySelector('form')).get('title')).toBe('Unsaved title');
    expect(new FormData(document.querySelector('form')).get('seo')).toBe('Unsaved SEO');
    expect(panel('seo_tab').dataset.state).toBe('inactive');
});

it('preserves the media cropper instance and unsaved crop when leaving and returning to Media', async () => {
    const cropper = { destroy: vi.fn(), getCroppedCanvas: vi.fn(() => ({ toDataURL: () => 'data:image/png;base64,YWJj' })) };
    vi.stubGlobal('Cropper', vi.fn(function () { return cropper; }));
    vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:photo');
    const revoke = vi.spyOn(URL, 'revokeObjectURL');
    await render('#media_tab', `
        <input id="cropper-upload-media" type="file" data-admin-cropper="media" data-config='{"cropper":{},"canvas":{"format":"png"}}' data-texts='{"drop":"Drop","browse":"browse","extensions":["png"],"hint":"","photo":"","error":"Failed"}'>
        <img id="cropper-container-media"><img id="cropper-preview-image-media">
        <input id="cropper-data-media"><input id="cropper-filename-media">
        <div id="cropper-toolbar-media"></div><p id="cropper-error-media"></p>`);
    initCropperFields();
    const input = document.getElementById('cropper-upload-media');
    Object.defineProperty(input, 'files', { value: [new File(['pixels'], 'photo.png', { type: 'image/png' })] });
    input.dispatchEvent(new Event('change'));
    document.getElementById('cropper-container-media').dispatchEvent(new Event('ready'));

    clickTab('content_tab');
    await nextTick();
    expect(panel('media_tab').dataset.state).toBe('inactive');
    clickTab('media_tab');
    await nextTick();

    expect(panel('media_tab').dataset.state).toBe('active');
    expect(document.getElementById('cropper-upload-media')).toBe(input);
    expect(window.Cropper).toHaveBeenCalledOnce();
    expect(cropper.destroy).not.toHaveBeenCalled();
    expect(revoke).not.toHaveBeenCalled();
    expect(document.getElementById('cropper-data-media').value).toBe('data:image/png;base64,YWJj');
    expect(document.getElementById('cropper-filename-media').value).toBe('photo.png');
});

it('moves focus and activates tabs with arrow keys, updating the hash', async () => {
    await render();
    tab('content_tab').focus();

    tab('content_tab').dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
    await nextTick();
    await nextTick();

    expect(document.activeElement).toBe(tab('seo_tab'));
    expect(selected()).toBe(tab('seo_tab'));
    expect(location.hash).toBe('#seo_tab');

    tab('seo_tab').dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }));
    await nextTick();
    await nextTick();

    expect(document.activeElement).toBe(tab('content_tab'));
    expect(location.hash).toBe('#content_tab');
});
