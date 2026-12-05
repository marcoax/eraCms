import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import AdminImagePreview from './AdminImagePreview.vue';
import { cleanupAdminFields, shareRootApp } from '../../admin/admin-fields';
import { showFieldPreview } from '../../admin/filemanager-preview';
import { refreshMediaGallery } from '../../admin/media-gallery';

vi.mock('vue-draggable-plus', () => ({ useDraggable: () => ({ pause: vi.fn(), resume: vi.fn() }) }));

let app;

afterEach(() => {
    app?.unmount();
    cleanupAdminFields(document);
    shareRootApp({ plugins: [], elementComponents: {} });
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

function preview(src, title) {
    return `<admin-image-preview src="${src}" title="${title}" label="Anteprima" close-label="Chiudi"></admin-image-preview>`;
}

async function render() {
    document.body.innerHTML = `<div id="app"><form>
        ${preview('/images/first.jpg', 'Prima immagine')}
        ${preview('/images/second.jpg', 'Seconda immagine')}
    </form></div>`;
    app = createApp({ components: { AdminImagePreview } });
    app.mount('#app');
    await nextTick();
}

async function open(trigger) {
    trigger.focus();
    trigger.click();
    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).not.toBeNull());
}

it.each(['button', 'Escape', 'outside'])('previews the selected image without submitting and closes with %s, restoring focus', async (method) => {
    await render();
    const submit = vi.fn((event) => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);
    const triggers = document.querySelectorAll('[aria-label="Anteprima"]');
    await open(triggers[1]);

    const dialog = document.querySelector('[role="dialog"]');
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/images/second.jpg');
    expect(dialog.querySelector('img').getAttribute('alt')).toBe('Seconda immagine');
    expect(document.getElementById(dialog.getAttribute('aria-labelledby')).textContent).toBe('Seconda immagine');
    expect(submit).not.toHaveBeenCalled();

    if (method === 'button') {
        dialog.querySelector('[aria-label="Chiudi"]').click();
    } else if (method === 'Escape') {
        document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    } else {
        const overlay = document.querySelector('[data-slot="dialog-overlay"]');
        overlay.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, pointerType: 'mouse', button: 0 }));
        overlay.click();
    }

    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
    await vi.waitFor(() => expect(document.activeElement).toBe(triggers[1]));
    await open(triggers[0]);
    expect(document.querySelector('[role="dialog"] img').getAttribute('src')).toBe('/images/first.jpg');
});

it('opens the preview from a thumbnail trigger', async () => {
    document.body.innerHTML = '<div id="app"><admin-image-preview src="/images/full.jpg" thumbnail="/images/thumb.jpg" title="Foto" label="Anteprima" close-label="Chiudi"></admin-image-preview></div>';
    app = createApp({ components: { AdminImagePreview } });
    app.mount('#app');
    await nextTick();

    const trigger = document.querySelector('[aria-label="Anteprima"]');
    expect(trigger.querySelector('img').getAttribute('src')).toBe('/images/thumb.jpg');
    expect(trigger.querySelector('.fa-eye')).toBeNull();
    await open(trigger);
    expect(document.querySelector('[role="dialog"] img').getAttribute('src')).toBe('/images/full.jpg');
});

it('fills the tile with the thumbnail trigger when tile is set', async () => {
    document.body.innerHTML = '<div id="app"><admin-image-preview src="/images/full.jpg" thumbnail="/images/thumb.jpg" tile title="Foto" label="Anteprima" close-label="Chiudi"></admin-image-preview></div>';
    app = createApp({ components: { AdminImagePreview } });
    app.mount('#app');
    await nextTick();

    const trigger = document.querySelector('[aria-label="Anteprima"]');
    expect(trigger.className).toContain('block w-full');
    expect(trigger.querySelector('img').className).toContain('aspect-square w-full');

    await open(trigger.querySelector('img'));
    expect(document.querySelector('[role="dialog"] img').getAttribute('src')).toBe('/images/full.jpg');
});

it('opens a working preview after the gallery is refreshed following an upload', async () => {
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    document.body.innerHTML = '<ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/articles/42/images"><li>Old image</li></ul>';
    shareRootApp({ plugins: [], elementComponents: { 'admin-image-preview': AdminImagePreview } });
    vi.stubGlobal('fetch', vi.fn(async () => new Response(`<li>${preview('/images/new.jpg', 'Nuova immagine')}</li>`, { headers: { 'Content-Type': 'text/html' } })));

    await refreshMediaGallery('images');
    await open(document.querySelector('[aria-label="Anteprima"]'));

    expect(document.querySelector('admin-image-preview')).toBeNull();
    expect(document.querySelector('[role="dialog"] img').getAttribute('src')).toBe('/images/new.jpg');
    await refreshMediaGallery('images');
    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
    await open(document.querySelector('[aria-label="Anteprima"]'));
    expect(document.querySelectorAll('[role="dialog"]')).toHaveLength(1);
});

it('releases an open saved-file preview before replacing or clearing the selected media', async () => {
    document.body.innerHTML = '<div id="saved"><span data-saved-file-image="thumbnail"></span></div>';
    shareRootApp({ plugins: [], elementComponents: { 'admin-image-preview': AdminImagePreview } });
    const box = document.getElementById('saved');
    const media = { title: 'First', file_name: 'one.jpg', media_type: 'images', cover_image: '/thumb.jpg', url: '/one.jpg' };
    showFieldPreview(box, media, 'View', 'Close');
    await open(document.querySelector('[aria-label="View"]'));

    showFieldPreview(box, { ...media, title: 'Second', url: '/two.jpg' }, 'View', 'Close');
    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
    await open(document.querySelector('[aria-label="View"]'));
    expect(document.querySelector('[role="dialog"] img').getAttribute('src')).toBe('/two.jpg');

    showFieldPreview(box, null, 'View', 'Close');
    await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
    expect(box.hidden).toBe(true);
});
