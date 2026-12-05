import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { initMultiselectFields } from './multiselect-fields';
import { notifyError } from '../components/composable/useNotifier';
import i18n from './i18n/i18n';

vi.mock('../components/composable/useNotifier', () => ({ notifyError: vi.fn(), notifyConfirm: vi.fn() }));

beforeEach(() => {
    vi.clearAllMocks();
    i18n.global.locale.value = 'it';
    document.head.innerHTML = '<meta name="csrf-token" content="csrf">';
    window.fetch = vi.fn();
});

// The apps outlive each test: close the portalled list before the next test wipes the body under it.
afterEach(async () => {
    if (document.querySelector('[data-slot="multiselect-content"]')) {
        click(document.querySelector('[data-slot="multiselect"] [aria-haspopup]'));
    }
    await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-content"]')).toBeNull());
});

function render(html) {
    document.body.innerHTML = `<form>${html}</form>`;
    initMultiselectFields();
    return document.querySelector('form');
}

function submitted(form) {
    return Array.from(new FormData(form).entries());
}

function click(element) {
    element.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
}

function options() {
    return Array.from(document.querySelectorAll('[data-slot="multiselect-option"]'));
}

function option(label) {
    return options().find((item) => item.textContent.trim() === label);
}

function searchInput() {
    return document.querySelector('[data-slot="multiselect"] input');
}

async function open() {
    click(searchInput());
    await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-content"]')).not.toBeNull());
}

function type(term) {
    const input = searchInput();
    input.value = term;
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

async function search(term) {
    type(term);
    await vi.waitFor(() => expect(fetch).toHaveBeenCalled());
    await vi.waitFor(() => expect(option('Alice')).toBeDefined());
}

describe('admin multiselect fields', () => {
    it('submits the initial single value and an empty one once cleared', async () => {
        const form = render(`
            <select class="form-control selectize" id="category_id" name="category_id" data-placeholder="Select category">
                <option value=""></option>
                <option value="1">Zeta</option>
                <option value="2" selected>Alpha</option>
            </select>`);

        expect(submitted(form)).toEqual([['category_id', '2']]);
        expect(document.querySelector('select')).toBeNull();

        click(document.querySelector('[data-clear]'));
        await nextTick();

        expect(submitted(form)).toEqual([['category_id', '']]);
    });

    it('submits a single value picked from the sorted options', async () => {
        const form = render(`
            <select class="form-control selectize" id="category_id" name="category_id">
                <option value=""></option>
                <option value="1">Zeta</option>
                <option value="2">Alpha</option>
            </select>`);

        expect(submitted(form)).toEqual([['category_id', '']]);
        await open();
        expect(options().map((item) => item.textContent.trim())).toEqual(['Alpha', 'Zeta']);

        click(option('Zeta'));
        await nextTick();

        expect(submitted(form)).toEqual([['category_id', '1']]);
    });

    it('labels a list filter with its empty option when no placeholder is given', async () => {
        render(`
            <select class="form-control selectize" id="status_id" name="status_id">
                <option value="">Status</option>
                <option value="1">Paid</option>
            </select>`);

        expect(searchInput().getAttribute('placeholder')).toBe('Status');
        await open();
        expect(option('Status')).toBeUndefined();
    });

    it('submits multiple values as an array and drops a removed tag', async () => {
        const form = render(`
            <select class="form-control selectizemulti" id="tag" name="tag[]" multiple>
                <option value=""></option>
                <option value="1" selected>News</option>
                <option value="2" selected>Sport</option>
                <option value="3">Travel</option>
            </select>`);

        expect(submitted(form)).toEqual([['tag[]', '1'], ['tag[]', '2']]);

        await open();
        click(option('Travel'));
        await nextTick();
        expect(submitted(form)).toEqual([['tag[]', '1'], ['tag[]', '2'], ['tag[]', '3']]);

        click(document.querySelector('[data-remove]'));
        await nextTick();
        expect(submitted(form)).toEqual([['tag[]', '2'], ['tag[]', '3']]);

        click(document.querySelector('[data-remove]'));
        await nextTick();
        click(document.querySelector('[data-remove]'));
        await nextTick();
        expect(submitted(form)).toEqual([]);
    });

    it.each([[7, '7'], ['007', '007'], ['user-A', 'user-A']])('searches the remote suggestions and submits id %s as a string', async (id, expected) => {
        fetch.mockResolvedValue(Response.json([{ id, value: 'Alice' }]));
        const form = render(`
            <select name="admin_user_id" id="admin_user_id" class="suggest-remote form-control"
                data-url="/admin/api/suggest" data-section="adminusers" data-field="admin_user_id"
                data-placeholder="User"></select>`);

        expect(submitted(form)).toEqual([['admin_user_id', '']]);

        await search('Ali');

        const url = new URL(fetch.mock.calls[0][0], 'http://localhost');
        expect(url.pathname).toBe('/admin/api/suggest');
        expect(Object.fromEntries(url.searchParams)).toEqual({ q: 'Ali', section: 'adminusers', field: 'admin_user_id' });
        expect(fetch.mock.calls[0][1]).toMatchObject({
            method: 'GET', credentials: 'same-origin', redirect: 'error',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': 'csrf' },
        });

        click(option('Alice'));
        await nextTick();
        expect(submitted(form)).toEqual([['admin_user_id', expected]]);
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('shows the caption of the remote selection the server restored and submits its id', async () => {
        const form = render(`
            <select name="admin_user_id" id="admin_user_id" class="suggest-remote form-control"
                data-url="/admin/api/suggest" data-section="adminusers" data-field="admin_user_id"
                data-placeholder="User"><option value="7" selected>Alice</option></select>`);

        expect(submitted(form)).toEqual([['admin_user_id', '7']]);
        expect(searchInput().value).toBe('Alice');

        await open();
        expect(options()).toEqual([]);
    });

    it('shows a valid empty result without an error and preserves the selection', async () => {
        fetch.mockResolvedValueOnce(Response.json([{ id: '007', value: 'Alice' }]))
            .mockResolvedValueOnce(Response.json([]));
        const form = render(`<select name="admin_user_id" class="suggest-remote" data-url="/admin/api/suggest"
            data-section="adminusers" data-field="admin_user_id"><option value="007" selected>Alice</option></select>`);

        await open();
        await search('Ali');
        type('absent');
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
        await vi.waitFor(() => expect(options()).toEqual([]));
        await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-content"]').textContent).toContain('Nessun risultato'));

        expect(submitted(form)).toEqual([['admin_user_id', '007']]);
        expect(notifyError).not.toHaveBeenCalled();
    });

    it.each([
        ['401', () => Response.json({}, { status: 401 })],
        ['403', () => Response.json({}, { status: 403 })],
        ['500', () => new Response('<html>Server error</html>', { status: 500 })],
        ['network failure', () => { throw new TypeError('Failed to fetch'); }],
        ['invalid JSON', () => new Response('{broken')],
        ['login redirect', () => Object.defineProperty(new Response('<html>Login</html>'), 'redirected', { value: true })],
        ['unexpected object', () => Response.json({ location: '/image.png' })],
        ['invalid suggestion', () => Response.json([null])],
    ])('reports %s once, preserves the selection, and allows a later search', async (_failure, response) => {
        fetch.mockImplementationOnce(response);
        const form = render(`<select name="admin_user_id" class="suggest-remote" data-url="/admin/api/suggest"
            data-section="adminusers" data-field="admin_user_id"><option value="007" selected>Alice</option></select>`);

        await open();
        type('failed');
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledExactlyOnceWith('Si è verificato un errore.'));

        expect(options()).toEqual([]);
        expect(submitted(form)).toEqual([['admin_user_id', '007']]);
        fetch.mockResolvedValueOnce(Response.json([{ id: 'user-B', value: 'Bob' }]));
        type('Bob');
        await vi.waitFor(() => expect(option('Bob')).toBeDefined());
        click(option('Bob'));
        await nextTick();
        expect(submitted(form)).toEqual([['admin_user_id', 'user-B']]);
        expect(notifyError).toHaveBeenCalledTimes(1);
    });

    it('keeps all selected remote tags and their labels after a failed search', async () => {
        fetch.mockRejectedValue(new TypeError('Failed to fetch'));
        const form = render(`<select name="users[]" multiple class="suggest-remote" data-url="/admin/api/suggest"
            data-section="adminusers" data-field="admin_user_id">
            <option value="007" selected>Alice</option><option value="user-B" selected>Bob</option></select>`);

        await open();
        type('failed');
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledExactlyOnceWith('Si è verificato un errore.'));

        expect(submitted(form)).toEqual([['users[]', '007'], ['users[]', 'user-B']]);
        expect(Array.from(document.querySelectorAll('[data-slot="multiselect-tag"] span')).map(tag => tag.textContent)).toEqual(['Alice', 'Bob']);
    });

    it('leaves plain selects and nameless Vue-rendered selects untouched', () => {
        render(`<select class="form-select" name="status"><option value="1">On</option></select>
            <select class="selectize form-select" id="21"><option value="5">Categories</option></select>`);

        expect(document.querySelector('select[name="status"]')).not.toBeNull();
        expect(document.querySelector('select.selectize')).not.toBeNull();
        expect(document.querySelector('[data-slot="multiselect"]')).toBeNull();
    });

    it('is named by the label of the select it replaces and shows its selected value', () => {
        render(`
            <label id="field-category_id-label" for="field-category_id">Category</label>
            <select class="form-control selectize" id="field-category_id" name="category_id" aria-required="true">
                <option value="2" selected>Alpha</option>
            </select>`);

        const input = searchInput();
        expect(document.querySelector('label').control).toBe(input);
        expect(input.value).toBe('Alpha');
        expect(input.getAttribute('aria-required')).toBe('true');
    });
});
