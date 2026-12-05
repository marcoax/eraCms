import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initListActions } from './list-actions';
import { notify, notifyConfirm, notifyError } from '../components/composable/useNotifier';
import i18n from './i18n/i18n';

vi.mock('../components/composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

let controller;
let confirm;

beforeEach(() => {
    vi.clearAllMocks();
    controller = new AbortController();
    window._ADMIN_SERVER_PATH = '/admin';
    window._CURMODEL = 'Article';
    window._CURSECTION = 'articles';
    i18n.global.locale.value = 'it';
    notifyConfirm.mockImplementation(() => new Promise((resolve) => { confirm = resolve; }));
    window.fetch = vi.fn();
    document.body.innerHTML = `
        <table><tbody>
            <tr id="row_1"><td><input data-list-value="Article_1" data-list-name="title" data-url="/admin/api/list-field/articles/1" value="Old"></td>
                <td><button type="button" role="switch" data-list-boolean="Article_1" data-list-name="is_active" data-url="/admin/api/list-field/articles/1" aria-checked="false"></button></td>
                <td><a data-role="edit-item" href="/admin/edit/article/1">Edit</a><a data-role="delete-item" data-message="Eliminare «Primo articolo»?" href="#" data-url="/admin/api/delete/articles/1">Delete</a></td></tr>
            <tr id="row_2"><td><a data-role="delete-item" href="#" data-url="/admin/api/delete/articles/2">Delete</a></td></tr>
        </tbody></table>`;
    initListActions(controller.signal);
});

afterEach(() => {
    controller.abort();
});

function switchState() {
    return document.querySelector('[data-list-boolean]').getAttribute('aria-checked');
}

function click(selector) {
    const event = new MouseEvent('click', { bubbles: true, cancelable: true });
    document.querySelector(selector).dispatchEvent(event);
    return event;
}

function response(body, ok = true) {
    return Response.json(body, { status: ok ? 200 : 422 });
}

function sent(call) {
    const [url, options] = fetch.mock.calls[call];
    return { url, method: options.method, body: options.body ? JSON.parse(options.body) : undefined };
}

describe('admin list actions', () => {
    it('leaves Vue controls alone while scoped Blade handlers save once and stop after cleanup', async () => {
        fetch.mockImplementation(async () => response({ status: 'OK', msg: 'Saved' }));
        const list = document.createElement('section');
        list.dataset.adminListVue = '';
        list.innerHTML = `<input data-list-value="1" data-list-name="title" data-url="/standard">
            <div data-admin-list-extension><input data-list-value="2" data-list-name="value" data-url="/extension"></div>`;
        document.body.append(list);
        const extension = list.querySelector('[data-admin-list-extension]');
        const local = new AbortController();
        initListActions(local.signal, extension);

        list.querySelector('input').dispatchEvent(new Event('change', { bubbles: true }));
        extension.querySelector('input').dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(sent(0).url).toBe('/extension');

        local.abort();
        extension.querySelector('input').dispatchEvent(new Event('change', { bubbles: true }));
        expect(fetch).toHaveBeenCalledTimes(1);
    });
    it('saves an inline checkbox as 1 when checked', async () => {
        fetch.mockImplementation(async () => response({ status: 'OK', msg: 'Saved' }));
        const input = document.querySelector('[data-list-value]');
        input.type = 'checkbox';
        input.className = 'form-check-input';
        input.dataset.listName = 'is_active';
        input.checked = true;

        input.dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));

        expect(sent(0)).toEqual({ url: '/admin/api/list-field/articles/1', method: 'PATCH', body: { field: 'is_active', value: '1' } });
        expect(fetch).toHaveBeenCalledTimes(1);
    });

    it('sends inline field and boolean payloads and shows success only after saving', async () => {
        fetch.mockImplementation(async () => response({ status: 'OK', msg: 'Saved' }));
        const input = document.querySelector('[data-list-value]');
        input.value = 'New';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(1));
        expect(sent(0)).toEqual({ url: '/admin/api/list-field/articles/1', method: 'PATCH', body: { field: 'title', value: 'New' } });
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));

        click('[data-list-boolean]');
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
        expect(sent(1)).toEqual({ url: '/admin/api/list-field/articles/1', method: 'PATCH', body: { field: 'is_active', value: '1' } });
        await vi.waitFor(() => expect(notify).toHaveBeenCalledTimes(2));
        expect(switchState()).toBe('true');

        click('[data-list-boolean]');
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(3));
        expect(sent(2).body.value).toBe('0');
        expect(switchState()).toBe('false');
    });

    it('moves a switch at once and ignores repeated activation while saving', async () => {
        let respond;
        fetch.mockImplementation(() => new Promise((resolve) => { respond = resolve; }));
        const button = document.querySelector('[data-list-boolean]');

        click('[data-list-boolean]');
        click('[data-list-boolean]');

        expect(fetch).toHaveBeenCalledTimes(1);
        expect(button.dataset.pending).toBe('true');
        expect(switchState()).toBe('true');
        respond(response({ status: 'OK', msg: 'Saved' }));
        await vi.waitFor(() => expect(button.dataset.pending).toBeUndefined());
        expect(switchState()).toBe('true');
    });

    it('rolls a switch back and displays the error when the save fails', async () => {
        let respond;
        fetch.mockImplementation(() => new Promise((resolve) => { respond = resolve; }));
        click('[data-list-boolean]');
        expect(switchState()).toBe('true');

        respond(response({ status: 'KO', errors: { value: ['Invalid value'] } }, false));
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Invalid value'));
        expect(switchState()).toBe('false');
        expect(document.querySelector('[data-list-boolean]').dataset.pending).toBeUndefined();
        expect(notify).not.toHaveBeenCalled();
    });

    it('reports a failed inline field save', async () => {
        fetch.mockImplementation(async () => response({ status: 'KO', errors: { value: ['Title is required'] } }, false));
        document.querySelector('[data-list-value]').dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Title is required'));
        expect(notify).not.toHaveBeenCalled();
    });

    it.each([
        ['validation', () => response({ status: 'KO', errors: { value: ['Title is required'] } }, false), 'Title is required'],
        ['network', () => Promise.reject(new TypeError('Offline')), 'Si è verificato un errore.'],
    ])('restores the last confirmed text after a %s failure and saves a later retry', async (_, failure, message) => {
        const input = document.querySelector('[data-list-value]');
        const change = (value) => { input.value = value; input.dispatchEvent(new Event('change', { bubbles: true })); };

        fetch.mockImplementationOnce(failure);
        change('Rejected');
        await vi.waitFor(() => expect(input.value).toBe('Old'));
        expect(notifyError).toHaveBeenCalledExactlyOnceWith(message);

        fetch.mockImplementationOnce(async () => response({ status: 'OK', msg: 'Saved' }));
        change('New');
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));
        expect(input.value).toBe('New');

        fetch.mockImplementationOnce(failure);
        change('Rejected again');
        await vi.waitFor(() => expect(input.value).toBe('New'));
    });

    it('restores the confirmed option of a rejected select', async () => {
        fetch.mockImplementation(async () => response({ status: 'KO', errors: { value: ['Not allowed'] } }, false));
        document.querySelector('td').innerHTML = `<select data-list-value="Article_1" data-list-name="category_id" data-url="/admin/api/list-field/articles/1">
            <option value="1">Oak</option><option value="2" selected>Pine</option></select>`;
        const select = document.querySelector('select');

        select.value = '1';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(select.value).toBe('2'));
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('Not allowed');
    });

    it('never restores an older value over a newer edit of the same field', async () => {
        const replies = [];
        fetch.mockImplementation(() => new Promise((resolve) => { replies.push(resolve); }));
        const input = document.querySelector('[data-list-value]');
        const change = (value) => { input.value = value; input.dispatchEvent(new Event('change', { bubbles: true })); };

        change('First');
        change('Second');
        replies[1](response({ status: 'OK', msg: 'Saved' }));
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));
        replies[0](response({ status: 'KO', errors: { value: ['Too late'] } }, false));
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Too late'));
        expect(input.value).toBe('Second');

        change('Third');
        change('Fourth');
        replies[2](response({ status: 'OK', msg: 'Saved' }));
        replies[3](response({ status: 'KO', errors: { value: ['Rejected'] } }, false));
        await vi.waitFor(() => expect(input.value).toBe('Third'));
    });

    it.each(['text', 'select'])('shows a late confirmed %s value after the newer edit was rejected', async (type) => {
        if (type === 'select') {
            document.querySelector('td').innerHTML = `<select data-list-value="Article_1" data-list-name="category_id" data-url="/admin/api/list-field/articles/1">
                <option selected>Old</option><option>First</option><option>Second</option><option>Third</option></select>`;
        }
        const replies = [];
        fetch.mockImplementation(() => new Promise((resolve) => { replies.push(resolve); }));
        const control = document.querySelector('[data-list-value]');
        const change = (value) => { control.value = value; control.dispatchEvent(new Event('change', { bubbles: true })); };

        change('First');
        change('Second');
        replies[1](response({ status: 'KO', errors: { value: ['Rejected'] } }, false));
        await vi.waitFor(() => expect(control.value).toBe('Old'));
        replies[0](response({ status: 'OK', msg: 'Saved' }));
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));
        expect(control.value).toBe('First');

        change('Third');
        replies[2](response({ status: 'KO', errors: { value: ['Rejected again'] } }, false));
        await vi.waitFor(() => expect(control.value).toBe('First'));
    });

    it('preserves a newer pending edit when an earlier save succeeds after a rejection', async () => {
        const replies = [];
        fetch.mockImplementation(() => new Promise((resolve) => { replies.push(resolve); }));
        const input = document.querySelector('[data-list-value]');
        const change = (value) => { input.value = value; input.dispatchEvent(new Event('change', { bubbles: true })); };

        change('First');
        change('Second');
        replies[1](response({ status: 'KO', errors: { value: ['Rejected'] } }, false));
        await vi.waitFor(() => expect(input.value).toBe('Old'));
        change('Third');
        replies[0](response({ status: 'OK', msg: 'Saved' }));
        await vi.waitFor(() => expect(notify).toHaveBeenCalledWith('Saved'));
        expect(input.value).toBe('Third');
        replies[2](response({ status: 'KO', errors: { value: ['Rejected again'] } }, false));
        await vi.waitFor(() => expect(input.value).toBe('First'));
    });

    it('shows a useful error when the server returns a non-JSON failure', async () => {
        fetch.mockImplementation(async () => new Response('Server Error', { status: 500 }));
        document.querySelector('[data-list-value]').dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Si è verificato un errore.'));
    });

    it('does not treat a login redirect response as a saved boolean', async () => {
        fetch.mockImplementation(async () => new Response('<html>login</html>'));
        click('[data-list-boolean]');
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Si è verificato un errore.'));
        expect(switchState()).toBe('false');
        expect(notify).not.toHaveBeenCalled();
    });

    it('confirms or cancels single deletion without sending a request', async () => {
        const event = click('#row_1 [data-role="delete-item"]');
        expect(event.defaultPrevented).toBe(true);
        expect(notifyConfirm).toHaveBeenCalledWith('Elimina elemento', expect.any(String), 'Elimina', 'Annulla',
            { text: 'Eliminare «Primo articolo»?', destructive: true });
        confirm({ isConfirmed: false });
        await Promise.resolve();
        expect(fetch).not.toHaveBeenCalled();
        expect(notifyConfirm).toHaveBeenCalledTimes(1);
    });

    it('falls back to the translated question when the link carries no message', () => {
        click('#row_2 [data-role="delete-item"]');
        expect(notifyConfirm.mock.calls[0][4]).toEqual({ text: 'Sei sicuro?', destructive: true });
    });

    it('sends DELETE with CSRF after confirmation and follows the server return URL', async () => {
        document.head.innerHTML = '<meta name="csrf-token" content="delete-token">';
        fetch.mockResolvedValueOnce(response({ status: 'OK', data: { redirect: '/admin/list/articles?title=Oak' } }));
        const previousUrl = window.location.href;
        click('#row_1 [data-role="delete-item"]');
        confirm({ isConfirmed: true });
        await vi.waitFor(() => expect(window.location.pathname).toBe('/admin/list/articles'));
        expect(window.location.search).toBe('?title=Oak');
        expect(sent(0)).toMatchObject({ url: '/admin/api/delete/articles/1', method: 'DELETE' });
        expect(fetch.mock.calls[0][1].headers['X-CSRF-TOKEN']).toBe('delete-token');
        window.history.replaceState(null, '', previousUrl);
    });

    it('keeps the current page and reports a rejected deletion', async () => {
        const previousUrl = window.location.href;
        fetch.mockResolvedValueOnce(response({ status: 'KO', message: 'Delete forbidden' }, false));
        click('#row_1 [data-role="delete-item"]');
        confirm({ isConfirmed: true });

        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Delete forbidden'));
        expect(window.location.href).toBe(previousUrl);
        expect(document.getElementById('row_1')).not.toBeNull();
    });

    it('copies through POST once and follows the section destination', async () => {
        document.body.insertAdjacentHTML('beforeend', '<a href="#" data-role="copy-item" data-url="/admin/duplicate/shared/1?title=Oak">Copy</a>');
        document.head.innerHTML = '<meta name="csrf-token" content="copy-token">';
        const previousUrl = window.location.href;
        fetch.mockResolvedValueOnce(response({ status: 'OK', data: { redirect: '/admin/edit/shared/2?title=Oak' } }));

        click('[data-role="copy-item"]');
        click('[data-role="copy-item"]');

        await vi.waitFor(() => expect(window.location.pathname).toBe('/admin/edit/shared/2'));
        expect(window.location.search).toBe('?title=Oak');
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(sent(0)).toMatchObject({ url: '/admin/duplicate/shared/1?title=Oak', method: 'POST' });
        expect(fetch.mock.calls[0][1].headers['X-CSRF-TOKEN']).toBe('copy-token');
        window.history.replaceState(null, '', previousUrl);
    });

    it('keeps the current page when copying is refused', async () => {
        document.body.insertAdjacentHTML('beforeend', '<a href="#" data-role="copy-item" data-url="/admin/duplicate/shared/1">Copy</a>');
        const previousUrl = window.location.href;
        fetch.mockResolvedValueOnce(response({ status: 'KO', message: 'Copy forbidden' }, false));

        click('[data-role="copy-item"]');

        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Copy forbidden'));
        expect(window.location.href).toBe(previousUrl);
    });
});
