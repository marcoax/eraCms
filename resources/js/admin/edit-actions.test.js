import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { deleteImage, deleteItem, initEditActions, initFileFocus, initImageRelationList } from './edit-actions';
import { notify, notifyConfirm, notifyError } from '../components/composable/useNotifier';
import i18n from './i18n/i18n';
import { protectEditForm } from './unsaved-changes';

vi.mock('../components/composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

let confirmed;
let formProtection;

afterEach(() => {
    formProtection?.stop();
    formProtection = undefined;
});

beforeEach(() => {
    vi.clearAllMocks();
    confirmed = true;
    window._ADMIN_SERVER_PATH = '/admin';
    window._CURSECTION = 'articles';
    notifyConfirm.mockImplementation(async () => ({ isConfirmed: confirmed }));
    window.fetch = vi.fn();
});

function response(body, ok = true) {
    return async () => Response.json(body, { status: ok ? 200 : 403 });
}

describe('admin edit actions', () => {
    beforeEach(() => {
        document.body.innerHTML = `
            <input name="image" value="photo.jpg">
            <div id="box_image_7"><a id="delete-image-7" data-locale="it">Delete</a></div>
            <ul><li id="box_media_3"><a id="delete_media_3" data-url="/admin/api/delete/media/3">Delete</a></li></ul>`;
    });

    it('clears an image field through the section list-field endpoint and hides its preview', async () => {
        fetch.mockImplementation(response({ msg: 'Deleted' }));

        await deleteImage(document.getElementById('delete-image-7'));

        const [url, options] = fetch.mock.calls[0];
        expect(url).toBe('/admin/api/list-field/articles/7');
        expect(options.method).toBe('PATCH');
        expect(JSON.parse(options.body)).toEqual({ field: 'image', value: '', locale: 'it' });
        expect(document.querySelector('input[name="image"]').value).toBe('');
        expect(document.getElementById('box_image_7').style.display).toBe('none');
        expect(notify).toHaveBeenCalledWith('Deleted');
    });

    it('does not mark persisted image deletion as pending or clear other unsaved form fields', async () => {
        document.body.innerHTML = '<form><input name="image" value="photo.jpg"><input name="title" value="Chair"><a id="delete-image-7"></a></form>';
        const form = document.querySelector('form');
        formProtection = await protectEditForm(form);
        fetch.mockImplementation(response({ msg: 'Deleted' }));
        await deleteImage(document.getElementById('delete-image-7'));
        expect(formProtection.isDirty()).toBe(false);

        form.elements.title.value = 'Table';
        form.elements.title.dispatchEvent(new Event('input', { bubbles: true }));
        form.elements.image.value = 'new.jpg';
        fetch.mockImplementation(response({ msg: 'Not allowed' }, false));
        await deleteImage(document.getElementById('delete-image-7'));
        expect(form.elements.image.value).toBe('new.jpg');
        expect(formProtection.isDirty()).toBe(true);

        fetch.mockImplementation(response({ msg: 'Deleted' }));
        await deleteImage(document.getElementById('delete-image-7'));
        expect(formProtection.isDirty()).toBe(true);
        expect(form.elements.title.value).toBe('Table');

        form.elements.title.value = 'Chair';
        form.elements.title.dispatchEvent(new Event('input', { bubbles: true }));
        const unload = new Event('beforeunload', { cancelable: true });
        window.dispatchEvent(unload);
        expect(unload.defaultPrevented).toBe(false);
    });

    it('deletes through the link url and removes its box', async () => {
        fetch.mockImplementation(response({ msg: 'Removed' }));

        await deleteItem(document.getElementById('delete_media_3'));

        expect(fetch).toHaveBeenCalledWith('/admin/api/delete/media/3', expect.objectContaining({ method: 'DELETE' }));
        expect(document.getElementById('box_media_3')).toBeNull();
        expect(notify).toHaveBeenCalledWith('Removed');
    });

    it('sends nothing when the confirmation is cancelled', async () => {
        confirmed = false;
        i18n.global.locale.value = 'it';

        await deleteItem(document.getElementById('delete_media_3'));
        await deleteImage(document.getElementById('delete-image-7'));

        expect(notifyConfirm.mock.calls.map(([title, , , , options]) => [title, options.destructive])).toEqual([['Elimina media', true], ['Elimina immagine', true]]);
        expect(fetch).not.toHaveBeenCalled();
        expect(document.getElementById('box_media_3')).not.toBeNull();
        expect(document.querySelector('input[name="image"]').value).toBe('photo.jpg');
    });

    it('keeps the item and reports the server message on failure', async () => {
        fetch.mockImplementation(response({ msg: 'Not allowed' }, false));

        await deleteItem(document.getElementById('delete_media_3'));
        await deleteImage(document.getElementById('delete-image-7'));

        expect(document.getElementById('box_media_3')).not.toBeNull();
        expect(document.getElementById('box_image_7').style.display).toBe('');
        expect(notifyError).toHaveBeenCalledTimes(2);
        expect(notifyError.mock.calls[0][0]).toContain('Not allowed');
        expect(notify).not.toHaveBeenCalled();
    });

    it('confirms a block deletion as an item, not as media', async () => {
        confirmed = false;
        i18n.global.locale.value = 'it';
        document.body.innerHTML = '<tr id="box_Block_3"><td><a id="delete_Block_3" data-delete-block data-url="/admin/api/delete/blocks/3">Delete</a></td></tr>';
        const controller = new AbortController();
        initEditActions(controller.signal);

        document.getElementById('delete_Block_3').click();

        await vi.waitFor(() => expect(notifyConfirm).toHaveBeenCalled());
        controller.abort();
        expect(notifyConfirm.mock.calls[0][0]).toBe('Elimina elemento');
        expect(fetch).not.toHaveBeenCalled();
    });
});

describe('admin image relation list', () => {
    it('writes the chosen image id and marks only that thumbnail active', () => {
        document.body.innerHTML = `
            <input id="cover_id" value="1">
            <a href="#" data-image-relation="cover_id" data-image-id="1" class="thumbnail active">1</a>
            <a href="#" data-image-relation="cover_id" data-image-id="2" class="thumbnail inactive">2</a>`;
        initImageRelationList();

        const [first, second] = document.querySelectorAll('[data-image-relation]');
        const event = new MouseEvent('click', { bubbles: true, cancelable: true });
        second.dispatchEvent(event);

        expect(document.getElementById('cover_id').value).toBe('2');
        expect(second.classList.contains('active')).toBe(true);
        expect(first.classList.contains('active')).toBe(false);
        expect(first.classList.contains('inactive')).toBe(true);
    });
});

describe('admin file inputs', () => {
    it('toggles has-focus while a file input is focused', () => {
        document.body.innerHTML = '<div class="form-file"><input type="file"><label>Choose</label></div>';
        initFileFocus();
        const input = document.querySelector('input');

        input.dispatchEvent(new FocusEvent('focus'));
        expect(input.classList.contains('has-focus')).toBe(true);

        input.dispatchEvent(new FocusEvent('blur'));
        expect(input.classList.contains('has-focus')).toBe(false);
    });
});
