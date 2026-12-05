import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { notify, notifyConfirm, notifyError } from '../components/composable/useNotifier';
import { initMediaGalleries, refreshMediaGallery } from './media-gallery';
import { cleanupAdminFields, shareRootApp } from './admin-fields';
import AdminImagePreview from '../components/admin/AdminImagePreview.vue';
import i18n from './i18n/i18n';

// SortableJS drags through pointer events happy-dom cannot reproduce: keep the
// draggable boundary here and replay the DOM move Sortable performs on drop.
const draggables = new Map();
vi.mock('vue-draggable-plus', () => ({
    useDraggable: (list, options) => {
        const controls = { pause: vi.fn(), resume: vi.fn(), destroy: vi.fn() };
        draggables.set(list.id, { ...options, ...controls });
        return controls;
    },
}));
vi.mock('../components/composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

let fetchServer;
let confirmed;

function htmlResponse(content) {
    return new Response(content, { headers: { 'Content-Type': 'text/html; charset=UTF-8' } });
}

function item(id, category = '') {
    return `<li id="box_media_${id}" data-media-category="${category}">${id}
        <button type="button" data-role="move-media" data-direction="up" id="up_${id}">up</button>
        <button type="button" data-role="move-media" data-direction="down" id="down_${id}">down</button>
        <a href="#" data-role="delete-media" id="delete_media_${id}" data-record-id="42" data-media-id="${id}">x</a></li>`;
}

beforeEach(() => {
    i18n.global.locale.value = 'en';
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    vi.stubGlobal('_CURSECTION', 'products');
    confirmed = true;
    notifyConfirm.mockImplementation(async () => ({ isConfirmed: confirmed }));
    fetchServer = vi.fn(async () => new Response(''));
    vi.stubGlobal('fetch', fetchServer);
    document.body.innerHTML = `
        <ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images">${item(1)}${item(2)}${item(3)}</ul>
        <ul id="simpleDocGallery" data-refresh-url="/admin/api/updateHtml/products/42/docs" data-sort-url="/admin/api/updateMediaSortList/products/42/docs"><li class="sort-disabled">No items</li></ul>`;
    initMediaGalleries();
});

afterEach(() => {
    cleanupAdminFields(document);
    shareRootApp({ plugins: [], elementComponents: {} });
    draggables.clear();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    vi.clearAllMocks();
});

/** Moves the last image first, the way Sortable leaves the DOM when the drop fires `onUpdate`. */
async function dragLastImageFirst() {
    const gallery = document.getElementById('simpleGallery');
    const options = draggables.get('simpleGallery');
    options.onStart();
    gallery.prepend(gallery.lastElementChild);
    await options.onUpdate();
    return gallery;
}

function order(list) {
    return Array.from(list.children, (child) => child.id);
}

function sortedIds(mediaType = 'images') {
    const [url, options] = fetchServer.mock.calls.at(-1);
    expect(url).toBe(`/admin/api/updateMediaSortList/products/42/${mediaType}`);
    expect(options.method).toBe('POST');
    return new URLSearchParams(options.body).getAll('media[]');
}

describe('admin media gallery sorting', () => {
    it('destroys sortable resources and stops its handlers before reactivation', async () => {
        const gallery = document.getElementById('simpleGallery');
        const destroy = draggables.get('simpleGallery').destroy;
        cleanupAdminFields(gallery);
        cleanupAdminFields(gallery);
        gallery.querySelector('[data-role="move-media"]').click();
        expect(fetchServer).not.toHaveBeenCalled();
        expect(destroy).toHaveBeenCalledOnce();

        initMediaGalleries();
        fetchServer.mockResolvedValue(new Response(''));
        gallery.querySelector('#down_1').click();
        await vi.waitFor(() => expect(fetchServer).toHaveBeenCalledOnce());
        expect(order(gallery)).toEqual(['box_media_2', 'box_media_1', 'box_media_3']);
    });
    it('makes both galleries sortable by their handle, leaving placeholder rows out', () => {
        expect([...draggables.keys()]).toEqual(['simpleGallery', 'simpleDocGallery']);
        expect(draggables.get('simpleGallery').draggable).toBe('li:not(.sort-disabled):not([hidden])');
        expect(draggables.get('simpleGallery').handle).toBe('[data-role="drag-media"]');
    });

    it('saves the new order with the jQuery UI serialize payload', async () => {
        const gallery = await dragLastImageFirst();

        expect(sortedIds()).toEqual(['3', '1', '2']);
        expect(order(gallery)).toEqual(['box_media_3', 'box_media_1', 'box_media_2']);
        expect(notifyError).not.toHaveBeenCalled();
    });

    it.each([
        ['a server error', async () => new Response('', { status: 500 })],
        ['a network failure', async () => { throw new TypeError('offline'); }],
    ])('restores the saved order after %s', async (_label, failure) => {
        fetchServer.mockImplementationOnce(failure);

        const gallery = await dragLastImageFirst();

        expect(order(gallery)).toEqual(['box_media_1', 'box_media_2', 'box_media_3']);
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('The new order could not be saved.');
    });
});

describe('admin media category filter', () => {
    function renderFilter() {
        document.body.innerHTML = `<form><fieldset>
            <input type="radio" name="myImgType" value="" checked>
            ${['7', '8', '9'].map((category) => `<input type="radio" name="myImgType" value="${category}">`).join('')}
            <button type="button" data-media-filter aria-pressed="false">Filter</button>
        </fieldset>
        <ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images">${item(1, '7')}${item(2, '8')}${item(3, '7')}${item(4)}<li class="sort-disabled" data-media-filter-empty hidden>No matches</li></ul>
        <ul id="simpleDocGallery" data-refresh-url="/admin/api/updateHtml/products/42/docs" data-sort-url="/admin/api/updateMediaSortList/products/42/docs">${item(5, '7')}${item(6, '8')}${item(7)}<li class="sort-disabled" data-media-filter-empty hidden>No matches</li></ul>
        </form>`;
        initMediaGalleries();
    }

    function choose(category) {
        const radio = document.querySelector(`[name="myImgType"][value="${category}"]`);
        radio.checked = true;
        radio.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function toggle() {
        document.querySelector('[data-media-filter]').click();
    }

    function visibleIds(gallery) {
        return Array.from(document.querySelectorAll(`#${gallery} > li[data-media-category]:not([hidden])`), (media) => media.id);
    }

    it('filters both galleries only when enabled and keeps the selected upload category when disabled', () => {
        renderFilter();
        choose('7');
        expect(visibleIds('simpleGallery')).toEqual(['box_media_1', 'box_media_2', 'box_media_3', 'box_media_4']);

        toggle();
        expect(document.querySelector('[data-media-filter]').getAttribute('aria-pressed')).toBe('true');
        expect(visibleIds('simpleGallery')).toEqual(['box_media_1', 'box_media_3']);
        expect(visibleIds('simpleDocGallery')).toEqual(['box_media_5']);

        choose('8');
        expect(visibleIds('simpleGallery')).toEqual(['box_media_2']);
        expect(visibleIds('simpleDocGallery')).toEqual(['box_media_6']);

        toggle();
        expect(visibleIds('simpleGallery')).toEqual(['box_media_1', 'box_media_2', 'box_media_3', 'box_media_4']);
        expect(visibleIds('simpleDocGallery')).toEqual(['box_media_5', 'box_media_6', 'box_media_7']);
        expect(new FormData(document.querySelector('form')).get('myImgType')).toBe('8');
        expect(fetchServer).not.toHaveBeenCalled();
    });

    it('filters uncategorized media and shows an empty state when the selected category has no matches', () => {
        renderFilter();
        toggle();
        expect(visibleIds('simpleGallery')).toEqual(['box_media_4']);
        expect(visibleIds('simpleDocGallery')).toEqual(['box_media_7']);

        choose('9');
        expect(visibleIds('simpleGallery')).toEqual([]);
        expect(visibleIds('simpleDocGallery')).toEqual([]);
        expect(Array.from(document.querySelectorAll('[data-media-filter-empty]'), (empty) => empty.hidden)).toEqual([false, false]);

        toggle();
        expect(Array.from(document.querySelectorAll('[data-media-filter-empty]'), (empty) => empty.hidden)).toEqual([true, true]);
    });

    it('reapplies the active category after upload refresh and updates the empty state after deletion', async () => {
        renderFilter();
        choose('7');
        toggle();
        fetchServer.mockResolvedValueOnce(htmlResponse(item(10, '7') + item(11, '8') + '<li class="sort-disabled" data-media-filter-empty hidden>No matches</li>'));

        await refreshMediaGallery('images');

        expect(visibleIds('simpleGallery')).toEqual(['box_media_10']);
        expect(document.getElementById('box_media_11').hidden).toBe(true);
        fetchServer.mockResolvedValueOnce(Response.json({ msg: 'Removed' }));
        document.getElementById('delete_media_5').click();
        await vi.waitFor(() => expect(document.querySelector('#simpleDocGallery [data-media-filter-empty]').hidden).toBe(false));
        expect(visibleIds('simpleGallery')).toEqual(['box_media_10']);
    });

    it.each(['button', 'drag'])('saves the complete order with hidden media kept in place after a filtered %s reorder', async (source) => {
        renderFilter();
        choose('7');
        toggle();
        const gallery = document.getElementById('simpleGallery');
        expect(document.getElementById('up_1').getAttribute('aria-disabled')).toBe('true');
        expect(document.getElementById('down_3').getAttribute('aria-disabled')).toBe('true');

        if (source === 'drag') {
            const draggable = draggables.get('simpleGallery');
            draggable.onStart();
            gallery.prepend(document.getElementById('box_media_3'));
            await draggable.onUpdate();
        } else {
            document.getElementById('down_1').click();
            await vi.waitFor(() => expect(draggables.get('simpleGallery').resume).toHaveBeenCalled());
        }

        expect(sortedIds()).toEqual(['3', '2', '1', '4']);
        expect(visibleIds('simpleGallery')).toEqual(['box_media_3', 'box_media_1']);
        expect(document.getElementById('box_media_2').hidden).toBe(true);
        expect(document.getElementById('box_media_4').hidden).toBe(true);
    });

    it('restores the complete order and keeps the filter active when a filtered reorder fails', async () => {
        renderFilter();
        choose('7');
        toggle();
        fetchServer.mockResolvedValueOnce(new Response('', { status: 500 }));

        document.getElementById('down_1').click();
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalled());

        expect(Array.from(document.querySelectorAll('#simpleGallery > li[data-media-category]'), (media) => media.id)).toEqual(['box_media_1', 'box_media_2', 'box_media_3', 'box_media_4']);
        expect(visibleIds('simpleGallery')).toEqual(['box_media_1', 'box_media_3']);
        expect(document.querySelector('[data-media-filter]').getAttribute('aria-pressed')).toBe('true');
    });
});

describe('admin media gallery up/down reorder', () => {
    function click(id) {
        document.getElementById(id).click();
    }

    it.each([
        ['up', 'up_2', ['box_media_2', 'box_media_1', 'box_media_3'], ['2', '1', '3']],
        ['down', 'down_2', ['box_media_1', 'box_media_3', 'box_media_2'], ['1', '3', '2']],
    ])('moves a media %s and saves the new order', async (_direction, button, expectedOrder, expectedIds) => {
        click(button);

        await vi.waitFor(() => expect(fetchServer).toHaveBeenCalled());
        expect(order(document.getElementById('simpleGallery'))).toEqual(expectedOrder);
        expect(sortedIds()).toEqual(expectedIds);
        expect(document.activeElement).toBe(document.getElementById(button));
    });

    it.each([['up_1'], ['down_3']])('leaves the gallery alone when %s has no place to go', async (button) => {
        click(button);
        await Promise.resolve();

        expect(fetchServer).not.toHaveBeenCalled();
        expect(order(document.getElementById('simpleGallery'))).toEqual(['box_media_1', 'box_media_2', 'box_media_3']);
    });

    it('restores the previous order when the move cannot be saved', async () => {
        fetchServer.mockResolvedValueOnce(new Response('', { status: 500 }));

        click('up_3');

        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledExactlyOnceWith('The new order could not be saved.'));
        expect(order(document.getElementById('simpleGallery'))).toEqual(['box_media_1', 'box_media_2', 'box_media_3']);
    });

    it.each([
        ['button', 200], ['button', 500], ['drag', 200], ['drag', 500],
    ])('blocks further reorders during a pending %s save and unlocks after HTTP %s', async (source, status) => {
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishSave = resolve; }));
        const gallery = document.getElementById('simpleGallery');
        const draggable = draggables.get('simpleGallery');
        if (source === 'drag') {
            draggable.onStart();
            gallery.prepend(gallery.lastElementChild);
            void draggable.onUpdate();
        } else {
            click('down_1');
        }
        const pendingOrder = source === 'drag'
            ? ['box_media_3', 'box_media_1', 'box_media_2']
            : ['box_media_2', 'box_media_1', 'box_media_3'];

        click('down_1');
        click('up_2');

        expect(fetchServer).toHaveBeenCalledTimes(1);
        expect(order(gallery)).toEqual(pendingOrder);
        expect(draggable.pause).toHaveBeenCalledOnce();
        expect(document.getElementById('down_1').getAttribute('aria-disabled')).toBe('true');

        finishSave(new Response('', { status }));
        await vi.waitFor(() => expect(draggable.resume).toHaveBeenCalledOnce());
        expect(document.getElementById('down_1').hasAttribute('aria-disabled')).toBe(false);
        expect(order(gallery)).toEqual(status === 200 ? pendingOrder : ['box_media_1', 'box_media_2', 'box_media_3']);

        click('down_1');
        expect(fetchServer).toHaveBeenCalledTimes(2);
        expect(sortedIds()).toEqual(status === 500 ? ['2', '1', '3'] : source === 'drag' ? ['3', '2', '1'] : ['2', '3', '1']);
    });

    it('keeps document reordering available while an image reorder is pending', async () => {
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishSave = resolve; }));
        const docs = document.getElementById('simpleDocGallery');
        docs.innerHTML = item(7) + item(8);

        click('down_1');
        click('down_7');

        expect(fetchServer).toHaveBeenCalledTimes(2);
        expect(order(docs)).toEqual(['box_media_8', 'box_media_7']);
        expect(sortedIds('docs')).toEqual(['8', '7']);
        finishSave(new Response(''));
        await vi.waitFor(() => expect(draggables.get('simpleGallery').resume).toHaveBeenCalledOnce());
    });
});

describe('admin media gallery refresh', () => {
    it('keeps only current working rows after a refreshed gallery receives a late failed reorder', async () => {
        shareRootApp({ plugins: [], elementComponents: { 'admin-image-preview': AdminImagePreview } });
        const media = id => item(id).replace('</li>', `<admin-image-preview src="/images/${id}.jpg" title="Image ${id}" label="Preview" close-label="Close"></admin-image-preview></li>`);
        fetchServer.mockResolvedValueOnce(htmlResponse(media(1) + media(2)));
        await refreshMediaGallery('images');
        const gallery = document.getElementById('simpleGallery');
        const oldRow = gallery.firstElementChild;
        oldRow.querySelector('[aria-label="Preview"]').click();
        await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).not.toBeNull());
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise(resolve => { finishSave = resolve; }));
        const save = dragLastImageFirst();
        expect(order(gallery)).toEqual(['box_media_2', 'box_media_1']);
        fetchServer.mockResolvedValueOnce(htmlResponse(media(1) + media(3)));

        await refreshMediaGallery('images');
        await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
        expect(oldRow.querySelector('[aria-label="Preview"]')).toBeNull();
        finishSave(new Response('', { status: 500 }));
        await save;

        expect(order(gallery)).toEqual(['box_media_1', 'box_media_3']);
        expect(oldRow.isConnected).toBe(false);
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('The new order could not be saved.');
        expect(gallery.hasAttribute('aria-busy')).toBe(false);
        expect(document.getElementById('down_1').hasAttribute('aria-disabled')).toBe(false);
        gallery.querySelector('[aria-label="Preview"]').click();
        await vi.waitFor(() => expect(document.querySelector('[role="dialog"] img')?.getAttribute('src')).toBe('/images/1.jpg'));

        fetchServer.mockResolvedValueOnce(new Response('', { status: 500 }));
        document.getElementById('down_1').click();
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledTimes(2));
        expect(order(gallery)).toEqual(['box_media_1', 'box_media_3']);
        await dragLastImageFirst();
        expect(sortedIds()).toEqual(['3', '1']);
        fetchServer.mockResolvedValueOnce(htmlResponse(media(4) + media(5)));
        await refreshMediaGallery('images');
        await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).toBeNull());
        expect(order(gallery)).toEqual(['box_media_4', 'box_media_5']);
        expect(draggables.get('simpleGallery').destroy).not.toHaveBeenCalled();
    });

    it('does not roll back or resume a disposed gallery after removal and reactivation', async () => {
        const gallery = document.getElementById('simpleGallery');
        const draggable = draggables.get('simpleGallery');
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise(resolve => { finishSave = resolve; }));
        const save = dragLastImageFirst();
        cleanupAdminFields(gallery);
        cleanupAdminFields(gallery);
        gallery.remove();
        const replacement = document.createElement('ul');
        replacement.id = 'simpleGallery';
        replacement.dataset.sortUrl = '/admin/api/updateMediaSortList/products/42/images';
        replacement.innerHTML = item(7) + item(8);
        document.body.append(replacement);
        initMediaGalleries();

        finishSave(new Response('', { status: 500 }));
        await save;

        expect(order(gallery)).toEqual(['box_media_3', 'box_media_1', 'box_media_2']);
        expect(order(replacement)).toEqual(['box_media_7', 'box_media_8']);
        expect(draggable.destroy).toHaveBeenCalledOnce();
        expect(draggable.resume).not.toHaveBeenCalled();
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('The new order could not be saved.');
        gallery.querySelector('#down_1').click();
        expect(fetchServer).toHaveBeenCalledOnce();
        replacement.querySelector('#down_7').click();
        await vi.waitFor(() => expect(draggables.get('simpleGallery').resume).toHaveBeenCalledOnce());
        expect(sortedIds()).toEqual(['8', '7']);
    });

    it('leaves a reactivated gallery in control of its own pending sort after old cleanup', async () => {
        const gallery = document.getElementById('simpleGallery');
        let finishOldSave;
        let finishNewSave;
        fetchServer.mockImplementationOnce(() => new Promise(resolve => { finishOldSave = resolve; }));
        const oldSave = dragLastImageFirst();
        cleanupAdminFields(gallery);
        initMediaGalleries();
        expect(gallery.hasAttribute('aria-busy')).toBe(false);
        fetchServer.mockImplementationOnce(() => new Promise(resolve => { finishNewSave = resolve; }));
        const newSave = dragLastImageFirst();

        finishOldSave(new Response('', { status: 500 }));
        await oldSave;

        expect(order(gallery)).toEqual(['box_media_2', 'box_media_3', 'box_media_1']);
        expect(gallery.getAttribute('aria-busy')).toBe('true');
        expect(draggables.get('simpleGallery').resume).not.toHaveBeenCalled();
        finishNewSave(new Response(''));
        await newSave;
        expect(gallery.hasAttribute('aria-busy')).toBe(false);
        expect(draggables.get('simpleGallery').resume).toHaveBeenCalledOnce();
    });

    it.each([
        ['images', 'simpleGallery', 'simpleDocGallery'],
        ['docs', 'simpleDocGallery', 'simpleGallery'],
    ])('reloads the %s gallery of the record and leaves the other alone', async (mediaType, refreshed, untouched) => {
        const untouchedHtml = document.getElementById(untouched).innerHTML;
        fetchServer.mockResolvedValueOnce(htmlResponse(item(9)));

        await refreshMediaGallery(mediaType);

        expect(fetchServer).toHaveBeenCalledWith(`/admin/api/updateHtml/products/42/${mediaType}`, expect.objectContaining({
            headers: expect.objectContaining({ 'X-Requested-With': 'XMLHttpRequest' }), redirect: 'error',
        }));
        expect(order(document.getElementById(refreshed))).toEqual(['box_media_9']);
        expect(document.getElementById(untouched).innerHTML).toBe(untouchedHtml);
    });

    it.each([
        ['HTTP 401', () => new Response('Unauthenticated', { status: 401 })],
        ['HTTP 500', () => new Response('Failed', { status: 500 })],
        ['a login redirect', () => {
            const response = htmlResponse('<form>Login</form>');
            Object.defineProperty(response, 'redirected', { value: true });
            return response;
        }],
    ])('leaves the gallery unchanged and rejects after %s, leaving feedback to its upload caller', async (_label, response) => {
        fetchServer.mockResolvedValueOnce(response());

        await expect(refreshMediaGallery('images')).rejects.toThrow('Unable to refresh gallery.');

        expect(order(document.getElementById('simpleGallery'))).toEqual(['box_media_1', 'box_media_2', 'box_media_3']);
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('keeps the gallery sortable after a reload', async () => {
        const gallery = document.getElementById('simpleGallery');
        fetchServer.mockResolvedValueOnce(htmlResponse(item(7) + item(8)));
        await refreshMediaGallery('images');

        await dragLastImageFirst();

        expect(document.getElementById('simpleGallery')).toBe(gallery);
        expect(draggables.size).toBe(2);
        expect(sortedIds()).toEqual(['8', '7']);
    });
});

describe('admin media gallery delete', () => {
    function clickDelete(id) {
        document.getElementById(`delete_media_${id}`).click();
    }

    it('removes a media once the server confirms the delete', async () => {
        fetchServer.mockResolvedValueOnce(Response.json({ msg: 'Removed' }));

        clickDelete(2);

        await vi.waitFor(() => expect(document.getElementById('box_media_2')).toBeNull());
        expect(fetchServer).toHaveBeenCalledWith('/admin/api/attached-media/products/42/2', expect.objectContaining({ method: 'DELETE' }));
        expect(notify).toHaveBeenCalledWith('Removed');
    });

    it('leaves the media in place when the delete fails', async () => {
        fetchServer.mockResolvedValueOnce(Response.json({ msg: 'Not allowed' }, { status: 403 }));

        clickDelete(2);

        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Not allowed'));
        expect(document.getElementById('box_media_2')).not.toBeNull();
    });

    it('deletes a media loaded by a reload', async () => {
        fetchServer.mockResolvedValueOnce(htmlResponse(item(9)));
        await refreshMediaGallery('images');
        fetchServer.mockResolvedValueOnce(Response.json({ msg: 'Removed' }));

        clickDelete(9);

        await vi.waitFor(() => expect(document.getElementById('box_media_9')).toBeNull());
        expect(fetchServer).toHaveBeenLastCalledWith('/admin/api/attached-media/products/42/9', expect.anything());
    });
});

describe('admin media gallery publication', () => {
    function image(id, published) {
        return `<li id="box_media_${id}"><button type="button" role="switch" data-role="publish-media" data-media-id="${id}"
            id="publication_${id}" aria-checked="${published}"></button></li>`;
    }

    function render(items) {
        document.body.innerHTML = `<ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images" data-publication-url="/admin/api/image-publication/articles/5">${items}</ul>
            <ul id="simpleDocGallery" data-refresh-url="/admin/api/updateHtml/products/42/docs" data-sort-url="/admin/api/updateMediaSortList/products/42/docs"></ul>`;
        initMediaGalleries();
    }

    function toggle(id) {
        document.getElementById(`publication_${id}`).click();
    }

    function checked(id) {
        return document.getElementById(`publication_${id}`).getAttribute('aria-checked');
    }

    beforeEach(() => render(image(1, true) + image(2, false)));

    it.each([[1, 'false', 0], [2, 'true', 1]])('saves only the publication of image %s', async (id, expected, is_active) => {
        fetchServer.mockResolvedValueOnce(Response.json({ status: 'OK' }));

        toggle(id);

        expect(checked(id)).toBe(expected);
        await vi.waitFor(() => expect(document.getElementById(`publication_${id}`).dataset.pending).toBeUndefined());
        const [url, options] = fetchServer.mock.calls[0];
        expect(url).toBe('/admin/api/image-publication/articles/5');
        expect(options.method).toBe('PATCH');
        expect(JSON.parse(options.body)).toEqual({ media: id, is_active });
        expect(checked(id)).toBe(expected);
        expect(notifyError).not.toHaveBeenCalled();
    });

    it.each([
        ['a server error', async () => Response.json({ status: 'KO' }, { status: 403 })],
        ['a network failure', async () => { throw new TypeError('offline'); }],
    ])('goes back to the confirmed state after %s', async (_label, failure) => {
        fetchServer.mockImplementationOnce(failure);

        toggle(1);

        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledExactlyOnceWith('The image publication could not be saved.'));
        expect(checked(1)).toBe('true');
    });

    it('ignores clicks on the same image while its save is pending', async () => {
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishSave = resolve; }));

        toggle(1);
        toggle(1);

        expect(fetchServer).toHaveBeenCalledOnce();
        expect(checked(1)).toBe('false');
        finishSave(Response.json({ status: 'OK' }));
        await vi.waitFor(() => expect(document.getElementById('publication_1').dataset.pending).toBeUndefined());
        expect(checked(1)).toBe('false');
    });

    it('works on the switches of a reloaded gallery without sending twice', async () => {
        fetchServer.mockResolvedValueOnce(htmlResponse(image(9, false)));
        await refreshMediaGallery('images');
        initMediaGalleries();
        fetchServer.mockResolvedValueOnce(Response.json({ status: 'OK' }));

        toggle(9);

        await vi.waitFor(() => expect(document.getElementById('publication_9').dataset.pending).toBeUndefined());
        expect(fetchServer).toHaveBeenCalledTimes(2);
        expect(checked(9)).toBe('true');
    });

    it.each([true, false])('updates the replacement switch when a pending save finishes with success=%s', async (success) => {
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishSave = resolve; }));
        toggle(1);
        fetchServer.mockResolvedValueOnce(htmlResponse(image(1, true)));
        await refreshMediaGallery('images');

        expect(checked(1)).toBe('false');
        expect(document.getElementById('publication_1').dataset.pending).toBe('true');
        finishSave(Response.json({ status: success ? 'OK' : 'KO' }));

        await vi.waitFor(() => expect(document.getElementById('publication_1').dataset.pending).toBeUndefined());
        expect(checked(1)).toBe(String(!success));
        if (!success) {
            expect(notifyError).toHaveBeenCalledExactlyOnceWith('The image publication could not be saved.');
        }
    });

    it('keeps a pending image locked after its switch is replaced by a refresh', async () => {
        let finishSave;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishSave = resolve; }));
        toggle(1);
        fetchServer.mockResolvedValueOnce(htmlResponse(image(1, true)));
        await refreshMediaGallery('images');

        toggle(1);
        const saves = fetchServer.mock.calls.filter(([, options]) => options?.method === 'PATCH');
        finishSave(Response.json({ status: 'OK' }));
        await vi.waitFor(() => expect(document.getElementById('publication_1').dataset.pending).toBeUndefined());

        expect(saves).toHaveLength(1);
        expect(checked(1)).toBe('false');
    });

    it('keeps the saved publication when an older gallery response arrives after the save', async () => {
        let finishRefresh;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishRefresh = resolve; }));
        const refresh = refreshMediaGallery('images');
        fetchServer.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        toggle(1);
        await vi.waitFor(() => expect(document.getElementById('publication_1').dataset.pending).toBeUndefined());

        finishRefresh(htmlResponse(image(1, true)));
        await refresh;

        expect(checked(1)).toBe('false');

        fetchServer.mockResolvedValueOnce(htmlResponse(image(1, true)));
        await refreshMediaGallery('images');
        expect(checked(1)).toBe('true');
    });

    it('releases publication state after a failed refresh so later server data can be applied', async () => {
        let finishRefresh;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishRefresh = resolve; }));
        const refresh = refreshMediaGallery('images');
        fetchServer.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        toggle(1);
        await vi.waitFor(() => expect(document.getElementById('publication_1').dataset.pending).toBeUndefined());
        expect(checked(1)).toBe('false');

        finishRefresh(new Response('Failed', { status: 500 }));
        await expect(refresh).rejects.toThrow('Unable to refresh gallery.');
        fetchServer.mockResolvedValueOnce(htmlResponse(image(1, true)));
        await refreshMediaGallery('images');

        expect(checked(1)).toBe('true');
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('preserves a save until both overlapping upload refreshes have finished', async () => {
        let finishFirstRefresh;
        let finishSecondRefresh;
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishFirstRefresh = resolve; }));
        const firstRefresh = refreshMediaGallery('images');
        fetchServer.mockImplementationOnce(() => new Promise((resolve) => { finishSecondRefresh = resolve; }));
        const secondRefresh = refreshMediaGallery('images');
        fetchServer.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        toggle(1);
        await vi.waitFor(() => expect(document.getElementById('publication_1').dataset.pending).toBeUndefined());

        finishSecondRefresh(htmlResponse(image(1, true)));
        await secondRefresh;
        finishFirstRefresh(htmlResponse(image(1, true)));
        await firstRefresh;

        expect(checked(1)).toBe('false');
    });
});
