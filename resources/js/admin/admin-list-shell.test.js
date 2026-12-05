import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick, onUnmounted } from 'vue';
import { createPinia } from 'pinia';
import { shareRootApp } from './admin-fields';
import AdminListShell from '../components/admin/AdminListShell.vue';
import TheModalView from '../components/admin/ModalView/TheModalView.vue';
import i18n from './i18n/i18n';
import ModalEditButton from '../components/admin/ModalView/ModalEditButton.vue';
import { useModalViewStore } from './store/useModalViewStore';
import { notify, notifyConfirm, notifyError } from '../components/composable/useNotifier';

vi.mock('../components/composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

let app;
beforeEach(() => {
    const realNow = Date.now;
    let last = realNow();
    // Distinct user events must not share the millisecond in which Vue attached a new listener.
    vi.spyOn(Date, 'now').mockImplementation(() => { last = Math.max(realNow(), last + 1); return last; });
});
const pageUrl = '/private/list/shared';
const column = (key, type = 'text', mobile = 'meta') => ({ key, type, mobile, label: key, class: '', orderable: true, sortDirection: null, sortRank: null });
/** A column the server reports as sorted, at the given priority. */
const sortedColumn = (base, direction, rank = 1) => ({ ...base, sortDirection: direction, sortRank: rank });
const cell = (column, value, extra = {}) => ({ column, kind: 'standard', value, options: [], url: null, thumbnail: null, edit: null, ...extra });
const field = (key, type = 'text', value = null, options = []) => ({ key, type, value, options, label: key, class: 'col-span-12', suggestUrl: null, enhanced: type === 'suggest', placeholder: key });
function data(overrides = {}) {
    return {
        section: { key: 'shared', label: '<b>Authorized label</b>' },
        search: { activeCount: 1, fields: [field('title', 'text', 'Oak')] },
        columns: [column('id'), column('title', 'text', 'title')],
        presentation: { actionLabels: false, booleanIcons: true, booleanLabels: false, iconSet: 'fa' },
        selectable: false, actions: [], extensions: { header: { kind: 'blade', html: '<span data-custom-header>Header {{ dangerous() }}</span>' } },
        rows: [{ id: '9007199254740993', label: 'Oak', group: 'Group A', opensGroup: true, actions: [], deleteMessage: null,
            cells: [cell('id', '9007199254740993'), cell('title', '<b>Oak {{ dangerous() }}</b>')] }],
        pagination: { total: 30, perPage: 25, currentPage: 1, lastPage: 2, from: 1, to: 25, pageSizes: [5, 25, 50, 100, 250, 500] },
        ...overrides,
    };
}
function deletableData(overrides = {}) {
    const rows = ['1', '2', '3'].map(id => ({ ...data().rows[0], id, label: `Record ${id}`, opensGroup: id === '1',
        deleteMessage: `Delete «Record ${id}»?`, cells: [cell('id', id), cell('title', `Record ${id}`)],
        actions: [{ key: 'delete', label: 'Delete', icon: 'trash', mode: 'link', method: 'DELETE', url: `/api/delete/shared/${id}`, mutation: { url: `/api/delete/shared/${id}`, method: 'DELETE' } }],
    }));
    return data({ selectable: true, rows, ...overrides });
}
function inlineFocusData() {
    return data({ columns: [column('sort', 'editable', 'control'), column('is_active', 'boolean', 'control')],
        rows: ['1', '2'].map(id => ({ ...data().rows[0], id, cells: [
            cell('sort', id, { edit: { url: `/fields/${id}`, method: 'PATCH', field: 'sort' } }),
            cell('is_active', false, { edit: { url: `/fields/${id}`, method: 'PATCH', field: 'is_active' } }),
        ] })),
    });
}
const response = (payload = data()) => Response.json({ status: 'OK', data: payload });
const busy = () => document.querySelector('[aria-busy]')?.getAttribute('aria-busy');
async function settled() {
    await nextTick();
    await vi.waitFor(() => expect(busy()).toBe('false'));
    await nextTick();
}
afterEach(() => {
    app?.unmount();
    app = null;
    document.body.innerHTML = '';
    document.querySelector('meta[name="csrf-token"]')?.remove();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    vi.resetAllMocks();
});
async function mount(result = response(), query = '?title=Oak', elementComponents = {}, modalProps = null, standbyModalProps = null) {
    i18n.global.locale.value = 'en';
    window.history.replaceState({}, '', `${pageUrl}${query}`);
    vi.stubGlobal('fetch', vi.fn(async () => result));
    document.body.innerHTML = '<button id="menu">Menu</button><div id="shell"></div>';
    const pinia = createPinia();
    shareRootApp({ plugins: [i18n, pinia], elementComponents });
    const shellProps = { dataUrl: `/private/api/list/shared${query}`, label: 'Initial label' };
    app = modalProps ? createApp({ render: () => h(AdminListShell, shellProps, {
        modal: ({ saved }) => [
            h(TheModalView, { ...modalProps, onSaved: saved }),
            standbyModalProps ? h(TheModalView, standbyModalProps) : null,
        ],
    }) }) : createApp(AdminListShell, shellProps);
    app.use(i18n).use(pinia).mount('#shell');
    await settled();
    return pinia;
}
function input(name, value) {
    const control = document.querySelector(`[name="${name}"]`);
    control.value = value;
    control.dispatchEvent(new Event('input', { bubbles: true }));
    control.dispatchEvent(new Event('change', { bubbles: true }));
}
function submit() {
    document.querySelector('form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
}
function click(selector) {
    document.querySelector(selector).dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
}
async function selectPage() {
    document.querySelector('thead input').click();
    await nextTick();
}

describe('AdminListShell', () => {
    it.each(['create', 'edit', 'copy'])('refreshes the applied query after a real %s modal save, without forcing saved rows into filters', async (mode) => {
        window._ADMIN_SERVER_PATH = '/private';
        const reload = vi.spyOn(window.location, 'reload').mockImplementation(() => {});
        const payload = data({ actions: [{ key: 'create-modal', label: 'New', mode: 'modal', method: 'POST', url: '/private/api/create/HpSlider?section=hpsliders' }] });
        const pinia = await mount(response(payload), '?title=Oak&orderBy=sort&orderType=desc', {}, {
            config: { title: { type: 'string', label: 'Title', default_value: 'Default title' } },
            modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' },
        });
        const store = useModalViewStore(pinia);
        if (mode === 'create') { click('[data-role="create-item"]'); }
        else {
            fetch.mockResolvedValueOnce(Response.json({ status: 'OK', data: { title: 'Oak', ...(mode === 'edit' ? { id: 7 } : {}) } }));
            await store.openRecord(mode, '7');
        }
        await nextTick();
        expect(store.state.open).toBe(true);
        expect(store.form.item.id).toBe(mode === 'edit' ? 7 : undefined);
        input('title', 'Unsent draft');
        store.form.item.title = 'Leaves filters';
        const refreshed = data({ rows: [], pagination: { ...payload.pagination, total: 0 }, actions: [] });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK', data: { id: 8 } }));
        fetch.mockResolvedValueOnce(response(refreshed));
        document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        await vi.waitFor(() => expect(store.state.open).toBe(false));
        await settled();
        expect(fetch.mock.calls.filter(([url, options]) => options?.method === 'POST' && !url.includes('/duplicate/'))).toHaveLength(1);
        expect(fetch.mock.calls.at(-1)[0]).toBe('http://localhost:3000/private/api/list/shared?title=Oak&orderBy=sort&orderType=desc');
        expect(document.querySelector('.list-count').textContent).toBe('0');
        expect(document.querySelector('table')).toBeNull();
        expect(document.querySelector('[data-role="create-item"]')).toBeNull();
        expect(reload).not.toHaveBeenCalled();
    });
    it.each(['validation', 'network'])('keeps %s failures in the list modal without refreshing', async (failure) => {
        window._ADMIN_SERVER_PATH = '/private';
        const pinia = await mount(response(), '?title=Oak', {}, {
            config: { title: { type: 'string', label: 'Title' } },
            modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' },
        });
        const store = useModalViewStore(pinia);
        store.openModal('create');
        await nextTick();
        store.form.item.title = 'Keep draft';
        if (failure === 'validation') {
            fetch.mockResolvedValueOnce(Response.json({ message: 'Invalid title', errors: { title: ['Invalid title'] } }, { status: 422 }));
        } else { fetch.mockRejectedValueOnce(new Error('Offline')); }
        document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        await vi.waitFor(() => expect(store.state.processing).toBe(false));
        await nextTick();
        expect(store.state.open).toBe(true);
        expect(store.form.item.title).toBe('Keep draft');
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(document.querySelector('.list-count').textContent).toBe('30');
        if (failure === 'validation') { expect(document.getElementById('editForm').textContent).toContain('Invalid title'); }
        else { expect(notifyError).toHaveBeenCalledTimes(1); }
    });
    it('refreshes a completed list save after switching owner without touching the profile form', async () => {
        window._ADMIN_SERVER_PATH = '/private';
        const reload = vi.spyOn(window.location, 'reload').mockImplementation(() => {});
        const pinia = await mount(response(), '?title=Oak&orderBy=sort&orderType=desc', {}, {
            config: { title: { type: 'string', label: 'Title' } },
            modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' },
        }, {
            config: { title: { type: 'string', label: 'Profile title' } },
            modalConfig: { section: 'adminusers', title: 'Profile', model: 'AdminUser' },
            name: 'profile', standby: true,
        });
        const store = useModalViewStore(pinia);
        store.openModal('create');
        await nextTick();
        input('title', 'Unsent search draft');
        store.form.item.title = 'Leaves filters';
        let finishSave;
        fetch.mockReturnValueOnce(new Promise(resolve => { finishSave = resolve; }));
        document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        click('.vue-modal-close');
        await nextTick();
        store.openModal('create', 'profile');
        store.form.item.title = 'Unsaved profile draft';
        store.form.errors = { title: 'Profile validation' };
        await nextTick();
        const profileForm = document.getElementById('editForm');
        fetch.mockResolvedValueOnce(response(data({ rows: [], pagination: { ...data().pagination, total: 0 } })));

        finishSave(Response.json({ status: 'OK', data: { id: 8 } }));

        await vi.waitFor(() => expect(document.querySelector('.list-count').textContent).toBe('0'));
        await settled();
        expect(fetch.mock.calls.filter(([url, options]) => options?.method === 'POST' && !url.includes('/duplicate/'))).toHaveLength(1);
        expect(fetch.mock.calls.at(-1)[0]).toBe('http://localhost:3000/private/api/list/shared?title=Oak&orderBy=sort&orderType=desc');
        expect(document.querySelector('table')).toBeNull();
        expect(store.state).toMatchObject({ owner: 'profile', open: true, model: 'AdminUser', section: 'adminusers', title: 'Profile' });
        expect(store.form.item.title).toBe('Unsaved profile draft');
        expect(store.form.errors).toEqual({ title: 'Profile validation' });
        expect(document.getElementById('editForm')).toBe(profileForm);
        expect(profileForm.textContent).toContain('Profile validation');
        expect(notify).toHaveBeenCalledTimes(1);
        expect(reload).not.toHaveBeenCalled();
    });
    it.each(['success', 'validation'])('keeps a reopened list form untouched by an older save %s', async (outcome) => {
        window._ADMIN_SERVER_PATH = '/private';
        const pinia = await mount(response(), '?title=Oak', {}, {
            config: { title: { type: 'string', label: 'Title' } },
            modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' },
        });
        const store = useModalViewStore(pinia);
        store.openModal('create');
        await nextTick();
        store.form.item.title = 'Original draft';
        let finishSave;
        fetch.mockReturnValueOnce(new Promise(resolve => { finishSave = resolve; }));
        document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        click('.vue-modal-close');
        await nextTick();
        store.openModal('create');
        store.form.item.title = 'New draft';
        await nextTick();
        fetch.mockResolvedValueOnce(response(data({ pagination: { ...data().pagination, total: 31 } })));

        finishSave(outcome === 'success'
            ? Response.json({ status: 'OK', data: { id: 8 } })
            : Response.json({ message: 'Old validation', errors: { title: ['Old validation'] } }, { status: 422 }));

        await vi.waitFor(() => expect(store.state.processing).toBe(false));
        if (outcome === 'success') {
            await vi.waitFor(() => expect(document.querySelector('.list-count').textContent).toBe('31'));
        }
        await settled();
        expect(fetch).toHaveBeenCalledTimes(outcome === 'success' ? 3 : 2);
        expect(fetch.mock.calls.filter(([url, options]) => options?.method === 'POST' && !url.includes('/duplicate/'))).toHaveLength(1);
        expect(store.state.open).toBe(true);
        expect(store.form.item.title).toBe('New draft');
        expect(store.form.errors).toEqual({});
        expect(document.querySelector('#editForm input').value).toBe('New draft');
        expect(notifyError).not.toHaveBeenCalled();
    });
    it('does not refresh an unmounted list or leave its modal registered after a pending save', async () => {
        window._ADMIN_SERVER_PATH = '/private';
        const pinia = await mount(response(), '?title=Oak', {}, { config: {}, modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' } });
        const store = useModalViewStore(pinia);
        store.openModal('create');
        await nextTick();
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        app.unmount();
        app = null;
        finish(Response.json({ status: 'OK', data: { id: 7 } }));
        await vi.waitFor(() => expect(store.state.processing).toBe(false));
        expect(document.body.style.overflow).toBe('');
        expect(store.state.owner).toBe('');
        expect(store.state.open).toBe(false);
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(notify).not.toHaveBeenCalled();
    });
    it('waits for newer browser navigation before refreshing a completed modal save', async () => {
        window._ADMIN_SERVER_PATH = '/private';
        const pinia = await mount(response(), '?title=Oak', {}, { config: {}, modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' } });
        const store = useModalViewStore(pinia);
        store.openModal('create');
        await nextTick();
        let finishSave;
        let finishNavigation;
        fetch.mockReturnValueOnce(new Promise(resolve => { finishSave = resolve; }));
        fetch.mockReturnValueOnce(new Promise(resolve => { finishNavigation = resolve; }));
        document.getElementById('editForm').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        window.history.pushState({ adminListPosition: 1 }, '', `${pageUrl}?title=Pine`);
        window.dispatchEvent(new PopStateEvent('popstate', { state: { adminListPosition: 1 } }));
        finishSave(Response.json({ status: 'OK', data: { id: 8 } }));
        await vi.waitFor(() => expect(store.state.open).toBe(false));
        expect(fetch).toHaveBeenCalledTimes(3);
        fetch.mockResolvedValueOnce(response(data({ search: { activeCount: 1, fields: [field('title', 'text', 'Pine')] } })));
        finishNavigation(response(data({ search: { activeCount: 1, fields: [field('title', 'text', 'Pine')] } })));
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(4));
        await settled();
        expect(fetch.mock.calls.at(-1)[0]).toContain('?title=Pine');
        expect(window.location.search).toBe('?title=Pine');
    });
    it('closes a saved modal before a failed refresh, reports the separate outcome and retries only the list', async () => {
        window._ADMIN_SERVER_PATH = '/private';
        const pinia = await mount(response(), '?title=Oak', {}, { config: {}, modalConfig: { section: 'hpsliders', title: 'Sliders', model: 'HpSlider' } });
        const store = useModalViewStore(pinia);
        store.openModal('create');
        await nextTick();
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK', data: { id: 8 } }));
        fetch.mockResolvedValueOnce(new Response('Offline', { status: 503 }));
        const form = document.getElementById('editForm');
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        await vi.waitFor(() => expect(document.querySelector('[role="alert"]')?.textContent).toContain('The action completed, but the list could not be refreshed.'));
        expect(store.state.open).toBe(false);
        expect(document.getElementById('editForm')).toBeNull();
        expect(document.querySelector('.list-count').textContent).toBe('30');
        fetch.mockResolvedValueOnce(response());
        click('button[aria-label="Refresh list"]');
        await settled();
        expect(fetch.mock.calls.filter(([url, options]) => options?.method === 'POST' && !url.includes('/duplicate/'))).toHaveLength(1);
        expect(document.querySelector('[role="alert"]')).toBeNull();
    });
    it('renders only projected toolbar actions and retains applied URLs after failed search', async () => {
        const actions = [
            { key: 'create', label: 'New', mode: 'link', method: 'GET', url: '/private/create/shared?title=Oak' },
            { key: 'export-csv', label: 'CSV', mode: 'link', method: 'GET', url: '/private/exportlist/shared/csv?title=Oak' },
            { key: 'export-xlsx', label: 'XLSX', mode: 'link', method: 'GET', url: '/private/exportlist/shared/xlsx?title=Oak' },
        ];
        await mount(response(data({ actions })));
        expect(document.querySelector('.action-bar a[data-role="create-item"]').getAttribute('href')).toBe(actions[0].url);
        expect(document.querySelector('[data-role="export-item"]').getAttribute('aria-label')).toBe('Export');
        expect(document.querySelector('[data-role="export-item"]').textContent.trim()).toBe('Export');
        click('[data-role="export-item"]');
        await nextTick();
        await vi.waitFor(() => expect(document.querySelector('[data-slot="dropdown-menu-content"] a')).not.toBeNull());
        expect(Array.from(document.querySelectorAll('[data-slot="dropdown-menu-content"] a')).map(a => a.getAttribute('href'))).toEqual(actions.slice(1).map(a => a.url));
        input('title', 'Draft');
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        submit();
        await nextTick();
        await vi.waitFor(() => expect(document.querySelector('[data-slot="dropdown-menu-content"]')).toBeNull());
        expect(document.querySelector('[data-role="export-item"]').disabled).toBe(true);
        const activation = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
        document.querySelector('.action-bar a').dispatchEvent(activation);
        expect(activation.defaultPrevented).toBe(true);
        finish(new Response('Offline', { status: 503 }));
        await settled();
        expect(document.querySelector('.action-bar a').getAttribute('href')).toBe(actions[0].url);
        fetch.mockResolvedValueOnce(response(data({ section: { key: 'shared', label: 'Updated' }, actions: [{ ...actions[0], url: '/private/create/shared?title=Draft' }], pagination: { ...data().pagination, total: 2 } })));
        submit();
        await settled();
        expect(document.querySelector('.action-bar h1').textContent).toContain('Updated');
        expect(document.querySelector('.list-count').textContent).toBe('2');
        expect(document.querySelector('.action-bar a').getAttribute('href')).toContain('title=Draft');
        expect(document.querySelector('[data-role="export-item"]')).toBeNull();
    });
    it.each([['fa', 'fa-solid fa-trash', ''], ['fontello', 'icon-trash', ''], ['mi', 'material-icons', 'trash'], ['mdi', 'mdi mdi-trash', '']])('preserves legacy action and selection markup with %s bulk icons', async (iconSet, iconClass, iconText) => {
        const payload = deletableData({ presentation: { ...data().presentation, actionLabels: true, iconSet } });
        await mount(response(payload));
        const header = document.querySelector('thead th.list-actions');
        expect(header?.textContent).toBe('Actions');
        const actions = document.querySelector('td.list-actions > div');
        expect(actions?.className).toBe('inline-flex items-center gap-0.5');
        expect(actions.querySelector('button').textContent).toContain('Delete');
        const all = document.querySelector('thead .form-check input');
        expect(document.querySelector(`thead label[for="${all.id}"] .sr-only`).textContent).toBe('Select all rows on this page');
        const rowBox = document.querySelector('#row_1 .form-check input');
        const label = document.querySelector(`#row_1 label[for="${rowBox.id}"]`);
        expect(label.classList.contains('form-check-label')).toBe(true);
        expect(label.querySelector('.sr-only').textContent).toBe('Select «Record 1»');
        label.click();
        await nextTick();
        expect(rowBox.checked).toBe(true);
        expect(document.querySelector('.list-bulk-bar').textContent).toContain('Selected: 1');
        const bulk = document.querySelector('.list-bulk-bar button');
        expect(bulk.querySelector('i').className).toBe(iconClass);
        expect(bulk.querySelector('i').textContent).toBe(iconText);
        expect(bulk.querySelector('i').getAttribute('aria-hidden')).toBe('true');
        expect(bulk.querySelector('span').classList.contains('max-md:sr-only')).toBe(true);
        expect(bulk.querySelector('span').textContent).toBe('Delete');
    });
    it('restores the focused inline switch after successful refresh and remount', async () => {
        const payload = inlineFocusData();
        await mount(response(payload));
        const original = document.querySelector('#row_1 [role="switch"]');
        original.focus();
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response(payload));
        original.click();
        await settled();
        const refreshed = document.querySelector('#row_1 [role="switch"]');
        expect(refreshed).not.toBe(original);
        expect(document.activeElement).toBe(refreshed);
    });
    it.each(['#row_1 [role="switch"]', 'th a[aria-label="Sort by sort, ascending"]', '[name="per_page"]'])('preserves the actual Tab destination %s rather than returning to the edited input', async (selector) => {
        const payload = inlineFocusData();
        await mount(response(payload));
        const edited = document.querySelector('#row_1 input');
        const next = document.querySelector(selector);
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        fetch.mockResolvedValueOnce(response(payload));
        edited.focus();
        edited.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }));
        edited.value = '3';
        edited.dispatchEvent(new Event('change', { bubbles: true }));
        next.focus();
        await nextTick();
        // happy-dom does not implement inert focus displacement; simulate that browser boundary explicitly.
        next.blur();
        finish(Response.json({ status: 'OK' }));
        await settled();
        expect(document.activeElement === document.querySelector(selector)).toBe(true);
        expect(document.activeElement).not.toBe(document.querySelector('#row_1 input'));
    });
    it('does not fall back to the edited input when a Tab destination cannot be retained', async () => {
        const payload = inlineFocusData();
        await mount(response(payload));
        const edited = document.querySelector('#row_1 input');
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        fetch.mockResolvedValueOnce(response(payload));
        edited.focus();
        edited.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }));
        edited.value = '3';
        edited.dispatchEvent(new Event('change', { bubbles: true }));
        edited.blur();
        finish(Response.json({ status: 'OK' }));
        await settled();
        expect(document.activeElement.tagName).toBe('BODY');
    });
    it.each(['save rejection', 'refresh failure'])('restores inline focus after %s once pending and inert are released', async (failure) => {
        const payload = inlineFocusData();
        await mount(response(payload));
        const toggle = document.querySelector('#row_1 [role="switch"]');
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        if (failure === 'refresh failure') { fetch.mockResolvedValueOnce(new Response('Offline', { status: 503 })); }
        toggle.focus();
        toggle.click();
        await nextTick();
        toggle.blur();
        finish(failure === 'save rejection' ? Response.json({ status: 'KO', msg: 'Rejected' }, { status: 422 }) : Response.json({ status: 'OK' }));
        await settled();
        expect(document.activeElement === toggle).toBe(true);
        expect(toggle.disabled).toBe(false);
        expect(toggle.getAttribute('aria-checked')).toBe(failure === 'save rejection' ? 'false' : 'true');
    });
    it.each(['menu', 'background'])('does not reclaim inline focus after the operator moves to the outside %s', async (destination) => {
        const payload = inlineFocusData();
        await mount(response(payload));
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        fetch.mockResolvedValueOnce(response(payload));
        const toggle = document.querySelector('#row_1 [role="switch"]');
        toggle.focus();
        toggle.click();
        if (destination === 'menu') { document.getElementById('menu').focus(); }
        else {
            document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));
            toggle.blur();
        }
        finish(Response.json({ status: 'OK' }));
        await settled();
        expect(document.activeElement === (destination === 'menu' ? document.getElementById('menu') : document.body)).toBe(true);
    });
    it('does not restore focus when the edited row has been filtered out even if the Tab destination survives', async () => {
        const payload = inlineFocusData();
        await mount(response(payload));
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        fetch.mockResolvedValueOnce(response({ ...payload, rows: [payload.rows[1]] }));
        const edited = document.querySelector('#row_1 input');
        edited.focus();
        edited.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }));
        edited.value = '3';
        edited.dispatchEvent(new Event('change', { bubbles: true }));
        document.querySelector('#row_2 input').focus();
        finish(Response.json({ status: 'OK' }));
        await settled();
        expect(document.getElementById('row_1')).toBeNull();
        expect(document.activeElement.tagName).toBe('BODY');
    });
    it.each(['navigation', 'unmount'])('does not jump focus on a late inline completion after %s', async (scenario) => {
        const payload = inlineFocusData();
        await mount(response(payload));
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        const toggle = document.querySelector('#row_1 [role="switch"]');
        toggle.focus();
        toggle.click();
        if (scenario === 'navigation') {
            fetch.mockResolvedValueOnce(response(payload));
            window.dispatchEvent(new PopStateEvent('popstate', { state: {} }));
            await vi.waitFor(() => expect(toggle.isConnected).toBe(false));
        } else {
            app.unmount();
            app = null;
        }
        finish(Response.json({ status: 'OK' }));
        await new Promise(resolve => requestAnimationFrame(resolve));
        expect(document.activeElement.tagName).toBe('BODY');
        expect(fetch).toHaveBeenCalledTimes(scenario === 'navigation' ? 3 : 2);
    });
    it('saves exact translated text through projected PATCH metadata once and reconciles the applied query', async () => {
        const payload = data({ columns: [column('title', 'editable', 'control')], rows: [{ ...data().rows[0], cells: [cell('title', 'Old', { edit: { url: '/fields/shared/9007199254740993', method: 'PATCH', field: 'title_en' } })] }] });
        await mount(response(payload), '?title=Oak&page=2');
        input('title', 'Unconfirmed search');
        const control = document.querySelector('[data-list-column="title"] input');
        expect(control.getAttribute('aria-label')).toContain('title');
        let resolveSave;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveSave = resolve; }));
        fetch.mockResolvedValueOnce(response(data({ rows: [], pagination: { ...data().pagination, total: 0 } })));
        control.value = '00012';
        control.dispatchEvent(new Event('change', { bubbles: true }));
        control.dispatchEvent(new Event('change', { bubbles: true }));
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch.mock.lastCall[0]).toBe('/fields/shared/9007199254740993');
        expect(fetch.mock.lastCall[1].method).toBe('PATCH');
        expect(JSON.parse(fetch.mock.lastCall[1].body)).toEqual({ field: 'title_en', value: '00012' });
        resolveSave(Response.json({ status: 'OK', msg: 'Saved' }));
        await vi.waitFor(() => expect(document.querySelector('table')).toBeNull());
        await settled();
        expect(new URL(fetch.mock.lastCall[0]).searchParams.get('title')).toBe('Oak');
        expect(notify).toHaveBeenCalledWith('Saved');
    });
    it.each(['validation', 'login', 'network'])('rolls back optimistic boolean writes once after %s failure and allows retry', async (failure) => {
        const payload = data({ columns: [column('paid', 'boolean', 'control')], rows: [{ ...data().rows[0], cells: [cell('paid', false, { edit: { url: '/fields/orders/1', method: 'PATCH', field: 'paid' } })] }] });
        await mount(response(payload));
        let finish;
        fetch.mockReturnValueOnce(new Promise((resolve, reject) => { finish = failure === 'network' ? () => reject(new TypeError('Offline')) : () => resolve(failure === 'login' ? new Response('<html>Login</html>') : Response.json({ status: 'KO', errors: { paid: ['Not writable'] } }, { status: 422 })); }));
        const toggle = document.querySelector('[role="switch"]');
        toggle.click();
        toggle.click();
        await nextTick();
        expect(toggle.getAttribute('aria-checked')).toBe('true');
        expect(toggle.disabled).toBe(true);
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(JSON.parse(fetch.mock.lastCall[1].body)).toEqual({ field: 'paid', value: '1' });
        finish();
        await vi.waitFor(() => expect(toggle.disabled).toBe(false));
        expect(toggle.getAttribute('aria-checked')).toBe('false');
        expect(notifyError).toHaveBeenCalledWith(failure === 'validation' ? 'Not writable' : 'Something went wrong');
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response(payload));
        toggle.click();
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(4));
        await settled();
    });
    it('saves editable relation string IDs without duplicate mobile controls and restores rejected text', async () => {
        const payload = data({ columns: [column('category', 'relation', 'title'), column('sort', 'editable', 'control')], rows: [{ ...data().rows[0], cells: [
            cell('category', '007', { options: [{ value: '', label: 'Choose' }, { value: '007', label: 'Oak' }, { value: '9007199254740993', label: 'Pine' }], edit: { url: '/fields/shared/1', method: 'PATCH', field: 'category_id' } }),
            cell('sort', '00012', { edit: { url: '/fields/shared/1', method: 'PATCH', field: 'sort' } }),
        ] }] });
        await mount(response(payload));
        expect(document.querySelectorAll('tbody select')).toHaveLength(1);
        expect(document.querySelector('.list-mobile-summary').textContent).toContain('Oak');
        const select = document.querySelector('tbody select');
        expect([...select.options].map(option => option.textContent)).toEqual(['Choose', 'Oak', 'Pine']);
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response(payload));
        select.value = '9007199254740993';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        expect(JSON.parse(fetch.mock.lastCall[1].body)).toEqual({ field: 'category_id', value: '9007199254740993' });
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(3));
        await settled();
        const text = document.querySelector('[data-list-column="sort"] input');
        fetch.mockResolvedValueOnce(Response.json({ errors: { sort: ['Must be numeric'] } }, { status: 422 }));
        text.value = 'Invalid';
        text.dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Must be numeric'));
        await settled();
        expect(text.value).toBe('00012');
    });
    it.each(['validation', 'login', 'network'])('restores the confirmed text and select values after a %s failure and keeps them usable for a retry', async (failure) => {
        const payload = data({ columns: [column('category', 'relation', 'title'), column('sort', 'editable', 'control')], rows: [{ ...data().rows[0], cells: [
            cell('category', '1', { options: [{ value: '1', label: 'Oak' }, { value: '2', label: 'Pine' }], edit: { url: '/fields/shared/1', method: 'PATCH', field: 'category_id' } }),
            cell('sort', '10', { edit: { url: '/fields/shared/1', method: 'PATCH', field: 'sort' } }),
        ] }] });
        const fail = () => failure === 'network' ? fetch.mockRejectedValueOnce(new TypeError('Offline'))
            : fetch.mockResolvedValueOnce(failure === 'login' ? new Response('<html>Login</html>') : Response.json({ status: 'KO', errors: { value: ['Rejected'] } }, { status: 422 }));
        await mount(response(payload));
        const text = () => document.querySelector('[data-list-column="sort"] input');
        const select = () => document.querySelector('tbody select');
        for (const [control, value] of [[text, 'Invalid'], [select, '2']]) {
            fail();
            control().value = value;
            control().dispatchEvent(new Event('change', { bubbles: true }));
            await settled();
        }
        expect(text().value).toBe('10');
        expect(select().value).toBe('1');
        expect(notifyError).toHaveBeenCalledTimes(2);
        expect(notifyError).toHaveBeenLastCalledWith(failure === 'validation' ? 'Rejected' : 'Something went wrong');

        const saved = data({ ...payload, rows: [{ ...payload.rows[0], cells: [{ ...payload.rows[0].cells[0], value: '2' }, { ...payload.rows[0].cells[1], value: '20' }] }] });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response(saved));
        text().value = '20';
        text().dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(5));
        await settled();
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response(saved));
        select().value = '2';
        select().dispatchEvent(new Event('change', { bubbles: true }));
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(7));
        await settled();
        expect(text().value).toBe('20');
        expect(select().value).toBe('2');
    });
    it('copies a row through POST once and follows its section destination', async () => {
        const previousUrl = window.location.href;
        const action = { key: 'copy', label: 'Copy', icon: 'copy', mode: 'link', method: 'POST', url: '/private/duplicate/shared/1?title=Oak' };
        await mount(response(data({ rows: [{ ...data().rows[0], actions: [action] }] })));
        document.head.insertAdjacentHTML('beforeend', '<meta name="csrf-token" content="copy-token">');
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK', data: { redirect: '/private/edit/shared/2?title=Oak' } }));
        const copy = document.querySelector('button[aria-label="Copy «Oak»"]');

        copy.click();
        copy.click();

        await vi.waitFor(() => expect(window.location.pathname).toBe('/private/edit/shared/2'));
        expect(window.location.search).toBe('?title=Oak');
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch.mock.lastCall[0]).toBe('/private/duplicate/shared/1?title=Oak');
        expect(fetch.mock.lastCall[1].method).toBe('POST');
        expect(fetch.mock.lastCall[1].headers['X-CSRF-TOKEN']).toBe('copy-token');
        window.history.replaceState(null, '', previousUrl);
    });
    it('keeps the list and restores its controls when copying fails', async () => {
        const previousUrl = window.location.href;
        const action = { key: 'copy', label: 'Copy', icon: 'copy', mode: 'link', method: 'POST', url: '/private/duplicate/shared/1' };
        await mount(response(data({ rows: [{ ...data().rows[0], actions: [action] }] })));
        fetch.mockResolvedValueOnce(Response.json({ message: 'Copy forbidden' }, { status: 403 }));
        const copy = document.querySelector('button[aria-label="Copy «Oak»"]');

        copy.click();

        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
        await vi.waitFor(() => expect(copy.disabled).toBe(false));
        expect(window.location.href).toBe(previousUrl);
        expect(document.querySelector('#row_9007199254740993')).not.toBeNull();
    });
    it('renders server-ordered actions with native CSRF impersonation and updates resend cells without duplicate submissions', async () => {
        const csrf = document.createElement('meta');
        csrf.name = 'csrf-token';
        csrf.content = 'native-post-token';
        document.head.append(csrf);
        const actions = ['edit', 'view', 'copy', 'impersonate', 'resend-notification', 'edit-modal', 'copy-modal', 'delete'].map(key => ({ key, label: key, icon: key === 'delete' ? 'trash' : 'edit', mode: key.endsWith('-modal') ? 'modal' : 'link', method: ['copy', 'copy-modal', 'impersonate', 'resend-notification'].includes(key) ? 'POST' : key === 'delete' ? 'DELETE' : 'GET', url: `/section-specific/${key}`, ...(key === 'delete' ? { mutation: { method: 'DELETE', url: '/delete/shared/1' } } : {}) }));
        await mount(response(data({ columns: [column('notified_at', 'text', 'title')], rows: [{ ...data().rows[0], actions, cells: [cell('notified_at', 'Never')] }] })));
        expect([...document.querySelectorAll('.list-actions [aria-label]')].map(element => element.getAttribute('aria-label'))).toEqual(actions.map(action => `${action.label} «Oak»`));
        expect(document.querySelector('.list-actions a').getAttribute('href')).toBe('/section-specific/edit');
        const form = document.querySelector('.list-actions form');
        expect(form.getAttribute('method')).toBe('POST');
        expect(form.getAttribute('action')).toBe('/section-specific/impersonate');
        expect(form.querySelector('input[name="_token"]').value).toBe('native-post-token');
        let intercepted;
        document.addEventListener('submit', event => { intercepted = event.defaultPrevented; event.preventDefault(); }, { once: true });
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        expect(intercepted).toBe(false);
        expect(fetch).toHaveBeenCalledTimes(1);
        let resolveResend;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveResend = resolve; }));
        const resend = document.querySelector('button[aria-label="resend-notification «Oak»"]');
        resend.click();
        resend.click();
        await nextTick();
        expect(resend.disabled).toBe(true);
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch.mock.lastCall[1].method).toBe('POST');
        resolveResend(Response.json({ status: 'OK', msg: 'Sent', data: { notified_at: '<b>Just now</b>' } }));
        await vi.waitFor(() => expect(resend.disabled).toBe(false));
        expect(document.querySelector('[data-list-column="notified_at"]').textContent).toBe('<b>Just now</b>');
        expect(document.querySelector('.list-mobile-summary').textContent).toContain('<b>Just now</b>');
        expect(document.querySelector('.list-mobile-summary b')).toBeNull();
        fetch.mockResolvedValueOnce(new Response('Failed', { status: 500 }));
        resend.click();
        await vi.waitFor(() => expect(resend.disabled).toBe(false));
        expect(document.querySelector('[data-list-column="notified_at"]').textContent).toBe('<b>Just now</b>');
    });
    it('selects only deletable current-page rows with a mixed select-all state and clears selection on navigation', async () => {
        await mount(response(deletableData()));
        const all = document.querySelector('thead input[type="checkbox"]');
        const boxes = [...document.querySelectorAll('tbody input[type="checkbox"]')];
        expect(all.getAttribute('aria-label')).toBe('Select all rows on this page');
        expect(boxes).toHaveLength(3);
        expect(document.querySelector('.list-bulk-bar')).toBeNull();
        boxes[0].click();
        await nextTick();
        expect(all.checked).toBe(false);
        expect(all.indeterminate).toBe(true);
        expect(document.querySelector('.list-bulk-bar').textContent).toContain('Selected: 1');
        all.click();
        await nextTick();
        expect(boxes.every(box => box.checked)).toBe(true);
        expect(all.checked).toBe(true);
        expect(all.indeterminate).toBe(false);
        expect(document.querySelector('.list-bulk-bar').textContent).toContain('Selected: 3');
        all.click();
        await nextTick();
        expect(boxes.every(box => !box.checked)).toBe(true);
        boxes[1].click();
        await nextTick();
        fetch.mockResolvedValueOnce(response(deletableData()));
        click('a[aria-label="Go to page 2"]');
        await settled();
        expect(document.querySelector('.list-bulk-bar')).toBeNull();
        expect([...document.querySelectorAll('tbody input[type="checkbox"]')].every(box => !box.checked)).toBe(true);
    });
    it.each([false, true])('requires selectable and delete capability, independently from inline boolean controls (%s)', async (selectable) => {
        await mount(response(deletableData({ selectable, columns: [column('is_active', 'boolean', 'control')], rows: [{ ...data().rows[0], actions: [], cells: [cell('is_active', true, { edit: { url: '/fields/1', method: 'PATCH', field: 'is_active' } })] }] })));
        expect(document.querySelector('[role="switch"]')).not.toBeNull();
        expect(document.querySelector('thead input, tbody input[type="checkbox"], .list-bulk-bar')).toBeNull();
    });
    it('names the single record confirmation, guards repeated activation and cancels without mutation', async () => {
        await mount(response(deletableData()));
        let confirm;
        notifyConfirm.mockImplementationOnce(() => new Promise(resolve => { confirm = resolve; }));
        const remove = document.querySelector('button[aria-label="Delete «Record 1»"]');
        remove.click();
        remove.click();
        expect(notifyConfirm).toHaveBeenCalledTimes(1);
        expect(notifyConfirm.mock.lastCall[4]).toEqual({ text: 'Delete «Record 1»?', destructive: true });
        confirm({ isConfirmed: false });
        await settled();
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(document.getElementById('row_1')).not.toBeNull();
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        const remaining = deletableData();
        fetch.mockResolvedValueOnce(response({ ...remaining, rows: remaining.rows.slice(1), pagination: { ...remaining.pagination, total: 2, lastPage: 1 } }));
        remove.click();
        await vi.waitFor(() => expect(document.getElementById('row_1')).toBeNull());
        await settled();
        expect(fetch.mock.calls[1][0]).toBe('/api/delete/shared/1');
        expect(fetch.mock.calls[1][1].method).toBe('DELETE');
        expect(document.querySelector('.list-count').textContent).toBe('2');
        expect(window.location.search).toBe('?title=Oak');
    });
    it('removes only bulk successes, preserves visible failed selection after reconciliation, and retries only failures', async () => {
        const payload = deletableData();
        await mount(response(payload));
        await selectPage();
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Protected' }, { status: 403 }));
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        const survivor = { ...payload, rows: [payload.rows[1]], pagination: { ...payload.pagination, total: 1, lastPage: 1, from: 1, to: 1 } };
        fetch.mockResolvedValueOnce(response(survivor));
        click('.list-bulk-bar button');
        click('.list-bulk-bar button');
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(5));
        await settled();
        expect(notifyConfirm).toHaveBeenCalledTimes(1);
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('2 deleted, 1 not deleted');
        expect(document.getElementById('row_1')).toBeNull();
        expect(document.getElementById('row_3')).toBeNull();
        expect(document.querySelector('#row_2 input').checked).toBe(true);
        expect(document.querySelector('.list-bulk-bar').textContent).toContain('Selected: 1');
        expect(document.querySelector('.list-count').textContent).toBe('1');
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response({ ...survivor, rows: [], pagination: { ...survivor.pagination, total: 0, from: null, to: null } }));
        click('.list-bulk-bar button');
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(7));
        await settled();
        expect(fetch.mock.calls[5][0]).toBe('/api/delete/shared/2');
        expect(document.querySelector('table, .list-bulk-bar')).toBeNull();
        expect(document.querySelector('.list-count').textContent).toBe('0');
    });
    it('keeps failed bulk rows selected after a successful mutation and failed refresh, with an explicit refresh retry', async () => {
        const payload = deletableData();
        await mount(response(payload));
        await selectPage();
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Protected' }, { status: 403 }));
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(new Response('Offline', { status: 503 }));
        click('.list-bulk-bar button');
        await settled();
        expect(document.getElementById('row_1')).toBeNull();
        expect(document.getElementById('row_3')).toBeNull();
        expect(document.querySelector('#row_2 input').checked).toBe(true);
        expect(document.querySelector('[role="alert"]').textContent).toContain('The action completed, but the list could not be refreshed.');
        fetch.mockResolvedValueOnce(response({ ...payload, rows: [payload.rows[1]], pagination: { ...payload.pagination, total: 1, lastPage: 1 } }));
        click('button[aria-label="Refresh list"]');
        await settled();
        expect(fetch).toHaveBeenCalledTimes(6);
        expect(document.querySelector('#row_2 input').checked).toBe(true);
        expect(document.querySelector('.list-count').textContent).toBe('1');
        expect(document.querySelector('[role="alert"]')).toBeNull();
    });
    it('reconciles a depleted last page once using the applied query and replaces rather than pushes history', async () => {
        const payload = deletableData({ pagination: { ...data().pagination, total: 6, perPage: 5, currentPage: 2, lastPage: 2, from: 6, to: 6 }, rows: [deletableData().rows[0]] });
        await mount(response(payload), '?title=Oak&per_page=5&page=2&orderBy=id&orderType=desc');
        input('title', 'Unapplied');
        const push = vi.spyOn(window.history, 'pushState');
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response({ ...payload, rows: [], pagination: { ...payload.pagination, total: 5, lastPage: 1 } }));
        fetch.mockResolvedValueOnce(response(deletableData({ pagination: { ...payload.pagination, total: 5, currentPage: 1, lastPage: 1, from: 1, to: 5 } })));
        click('button[aria-label="Delete «Record 1»"]');
        await settled();
        expect(fetch).toHaveBeenCalledTimes(4);
        expect(Object.fromEntries(new URL(fetch.mock.lastCall[0]).searchParams)).toEqual({ title: 'Oak', per_page: '5', page: '1', orderBy: 'id', orderType: 'desc' });
        expect(window.location.search).toBe('?title=Oak&per_page=5&page=1&orderBy=id&orderType=desc');
        expect(document.querySelector('.list-count').textContent).toBe('5');
        expect(push).not.toHaveBeenCalled();
        expect(document.querySelector('.list-bulk-bar')).toBeNull();
    });
    it('commits a stable zero-result state from a depleted last page without another request or hidden selection', async () => {
        const payload = deletableData({ rows: [deletableData().rows[0]], pagination: { ...data().pagination, currentPage: 3, lastPage: 3, total: 1 } });
        await mount(response(payload), '?title=Oak&page=3');
        await selectPage();
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response({ ...payload, rows: [], pagination: { ...payload.pagination, total: 0, lastPage: 1 } }));
        click('.list-bulk-bar button');
        await settled();
        expect(fetch).toHaveBeenCalledTimes(3);
        expect(document.querySelector('table, nav, .list-bulk-bar')).toBeNull();
        expect(document.querySelector('.list-count').textContent).toBe('0');
        expect(window.location.search).toBe('?title=Oak');
    });
    it('drops failed selections that the refreshed result no longer contains', async () => {
        const payload = deletableData();
        await mount(response(payload));
        await selectPage();
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Protected' }, { status: 403 }));
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK' }));
        fetch.mockResolvedValueOnce(response({ ...payload, rows: [payload.rows[0]], pagination: { ...payload.pagination, total: 1 } }));
        click('.list-bulk-bar button');
        await settled();
        expect(document.querySelector('.list-bulk-bar')).toBeNull();
        expect(document.querySelector('#row_1 input').checked).toBe(false);
    });
    it.each(['resend', 'delete'])('does not apply a stale %s completion to a replaced result or trigger another refresh', async (action) => {
        const payload = deletableData();
        payload.rows[0].actions.unshift({ key: 'resend-notification', label: 'Resend', icon: 'envelope', method: 'POST', mode: 'link', url: '/resend/1' });
        await mount(response(payload));
        let finish;
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        click(action === 'delete' ? 'button[aria-label="Delete «Record 1»"]' : 'button[aria-label="Resend «Record 1»"]');
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
        const replaced = deletableData({ rows: [{ ...payload.rows[0], label: 'Replacement', cells: [cell('id', '1'), cell('title', 'Replacement')] }] });
        fetch.mockResolvedValueOnce(response(replaced));
        window.history.replaceState({}, '', `${pageUrl}?title=Replacement`);
        window.dispatchEvent(new PopStateEvent('popstate', { state: {} }));
        await vi.waitFor(() => expect(document.querySelector('[data-list-column="title"]').textContent).toBe('Replacement'));
        finish(Response.json({ status: 'OK', data: { title: 'Obsolete' } }));
        await settled();
        expect(document.querySelector('[data-list-column="title"]').textContent).toBe('Replacement');
        expect(fetch).toHaveBeenCalledTimes(3);
        expect(notify).not.toHaveBeenCalled();
    });
    it('does not send a confirmed delete for a result replaced while its confirmation was open', async () => {
        await mount(response(deletableData()));
        let confirm;
        notifyConfirm.mockImplementationOnce(() => new Promise(resolve => { confirm = resolve; }));
        click('button[aria-label="Delete «Record 1»"]');
        fetch.mockResolvedValueOnce(response(data()));
        window.dispatchEvent(new PopStateEvent('popstate', { state: {} }));
        await vi.waitFor(() => expect(document.querySelector('.list-actions')).toBeNull());
        confirm({ isConfirmed: true });
        await settled();
        expect(fetch).toHaveBeenCalledTimes(2);
    });
    it('does not reconcile or notify a pending successful inline write after unmount', async () => {
        await mount(response(data({ columns: [column('sort', 'editable', 'control')], rows: [{ ...data().rows[0], cells: [cell('sort', '1', { edit: { url: '/fields/shared/1', method: 'PATCH', field: 'sort' } })] }] })));
        let finish;
        fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
        const control = document.querySelector('tbody input');
        control.value = '2';
        control.dispatchEvent(new Event('change', { bubbles: true }));
        app.unmount();
        app = null;
        finish(Response.json({ status: 'OK' }));
        await new Promise(resolve => requestAnimationFrame(resolve));
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(notify).not.toHaveBeenCalled();
    });
    it('rolls back a failed switch even while history navigation is pending and later fails', async () => {
        const payload = data({ columns: [column('is_active', 'boolean', 'control')], rows: [{ ...data().rows[0], cells: [cell('is_active', false, { edit: { url: '/fields/1', method: 'PATCH', field: 'is_active' } })] }] });
        await mount(response(payload));
        let finishSave;
        let finishNavigation;
        fetch.mockReturnValueOnce(new Promise(resolve => { finishSave = resolve; }));
        click('[role="switch"]');
        fetch.mockReturnValueOnce(new Promise(resolve => { finishNavigation = resolve; }));
        window.dispatchEvent(new PopStateEvent('popstate', { state: {} }));
        finishSave(Response.json({ status: 'KO', msg: 'Forbidden' }, { status: 403 }));
        await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Forbidden'));
        finishNavigation(new Response('Offline', { status: 503 }));
        await settled();
        expect(document.querySelector('[role="switch"]').getAttribute('aria-checked')).toBe('false');
        expect(fetch).toHaveBeenCalledTimes(3);
    });
    it('cancels a bulk confirmation without requests or lost selection and retains rows when every delete fails', async () => {
        await mount(response(deletableData()));
        await selectPage();
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: false });
        click('.list-bulk-bar button');
        await settled();
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(document.querySelector('.list-bulk-bar').textContent).toContain('Selected: 3');
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(new Response('<html>Login</html>'));
        fetch.mockRejectedValueOnce(new TypeError('Offline'));
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Protected' }, { status: 403 }));
        click('.list-bulk-bar button');
        await settled();
        expect(fetch).toHaveBeenCalledTimes(4);
        expect(document.querySelectorAll('tbody tr[id]')).toHaveLength(3);
        expect([...document.querySelectorAll('tbody input')].every(box => box.checked)).toBe(true);
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('0 deleted, 3 not deleted');
    });
    it('keeps a failed single delete visible and reports its server error without a refresh', async () => {
        await mount(response(deletableData()));
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Protected' }, { status: 403 }));
        click('button[aria-label="Delete «Record 1»"]');
        await settled();
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(document.getElementById('row_1')).not.toBeNull();
        expect(notifyError).toHaveBeenCalledExactlyOnceWith('Protected');
    });
    it('opens projected edit and copy modal actions in the section page owner, not the profile standby', async () => {
        vi.stubGlobal('_ADMIN_SERVER_PATH', '/private');
        const actions = ['edit-modal', 'copy-modal'].map(key => ({ key, label: key === 'edit-modal' ? 'Edit' : 'Copy', icon: 'edit', mode: 'modal', method: key === 'copy-modal' ? 'POST' : 'GET', url: `/private/api/${key === 'edit-modal' ? 'edit' : 'duplicate'}/Example/9007199254740993?section=shared` }));
        const pinia = await mount(response(data({ rows: [{ ...data().rows[0], actions }] })));
        const store = useModalViewStore(pinia);
        store.registerModal('section-page', () => Object.assign(store.state, { model: 'Example', section: 'shared', title: 'Shared examples' }));
        store.registerModal('profile', () => Object.assign(store.state, { model: 'AdminUser', section: 'adminusers', title: 'Profile' }), true);
        store.openModal('edit', 'profile');
        store.state.open = false;
        for (const [index, action] of actions.entries()) {
            let finish;
            fetch.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
            const button = document.querySelector(`button[aria-label="${action.label} «Oak»"]`);
            expect(button).not.toBeNull();
            button.click();
            button.click();
            await nextTick();
            expect(button.disabled).toBe(true);
            expect(fetch).toHaveBeenCalledTimes(index + 2);
            expect(fetch.mock.lastCall[0]).toBe(action.url);
            finish(Response.json({ status: 'OK', data: { id: '9007199254740993', title: 'Loaded record' } }));
            await settled();
            expect(store.state).toMatchObject({ owner: 'section-page', model: 'Example', section: 'shared', title: 'Shared examples', mode: index === 0 ? 'edit' : 'copy', open: true, processing: false });
            expect(store.form.item.title).toBe('Loaded record');
            store.state.open = false;
        }
        fetch.mockResolvedValueOnce(new Response('<html>Login</html>'));
        click('button[aria-label="Edit «Oak»"]');
        await settled();
        expect(store.state.open).toBe(false);
        expect(notifyError).toHaveBeenCalledWith('Something went wrong');
    });
    it('opens real fragment modal buttons through the page Pinia and i18n after repeated activation and replacement', async () => {
        vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
        const payload = id => data({
            columns: [column('custom', 'custom', 'hidden')],
            rows: [{ ...data().rows[0], cells: [{ column: 'custom', kind: 'blade', html: `<modal-edit-button item-id="${id}" icon="fa-pencil-alt"></modal-edit-button>` }] }],
        });
        const pinia = await mount(response(payload('30')), '?title=Oak', { 'modal-edit-button': ModalEditButton });
        const store = useModalViewStore(pinia);
        store.registerModal('page', () => Object.assign(store.state, { model: 'Example', section: 'shared', title: 'Examples' }));
        let requests = 1;
        for (const [id, label] of [['30', 'Edit'], ['31', 'Modifica'], ['32', 'Modifica']]) {
            const button = document.querySelector('[data-list-column="custom"] a');
            expect(button.getAttribute('aria-label')).toBe(label);
            expect(button.querySelector('i').classList.contains('fa-pencil-alt')).toBe(true);
            for (let activation = 0; activation < 2; activation++) {
                store.state.open = false;
                fetch.mockResolvedValueOnce(Response.json({ status: 'OK', data: { id, title: `Record ${id}` } }));
                button.click();
                await vi.waitFor(() => expect(store.state.open).toBe(true));
                expect(store.state).toMatchObject({ owner: 'page', mode: 'edit', section: 'shared', processing: false });
                expect(store.form.item).toEqual({ id, title: `Record ${id}` });
                expect(fetch.mock.lastCall[0]).toBe(`/admin/api/edit/Example/${id}?section=shared`);
                expect(fetch).toHaveBeenCalledTimes(++requests);
            }
            if (id !== '32') {
                i18n.global.locale.value = 'it';
                fetch.mockResolvedValueOnce(response(payload(String(Number(id) + 1))));
                submit();
                await settled();
                requests++;
            } else {
                app.unmount();
                app = null;
            }
            await nextTick();
            expect(button.isConnected).toBe(false);
            expect(document.querySelectorAll('[data-list-column="custom"] a')).toHaveLength(id === '32' ? 0 : 1);
            expect(fetch).toHaveBeenCalledTimes(requests);
            expect(document.querySelector('[role="tooltip"]')).toBeNull();
        }
    });
    it('replaces Blade fragments without retaining component resources and disposes them on unmount', async () => {
        const activated = vi.fn();
        const Resource = defineComponent({
            props: { value: { type: String, required: true } },
            setup(props) {
                const activate = () => activated(props.value);
                window.addEventListener('extension-activate', activate);
                onUnmounted(() => window.removeEventListener('extension-activate', activate));
                return () => h('span', props.value);
            },
        });
        const payload = value => data({
            columns: [column('custom', 'custom', 'hidden')],
            rows: [{ ...data().rows[0], cells: [{ column: 'custom', kind: 'blade', html: `<resource-probe value="${value}"></resource-probe><b>{{ dangerous() }}</b>` }] }],
        });
        await mount(response(payload('first')), '?title=Oak', { 'resource-probe': Resource });
        expect(document.querySelector('[data-list-column="custom"] b').textContent).toBe('{{ dangerous() }}');
        for (const value of ['second', 'third']) {
            fetch.mockResolvedValueOnce(response(payload(value)));
            submit();
            await settled();
            activated.mockClear();
            window.dispatchEvent(new Event('extension-activate'));
            expect(activated.mock.calls).toEqual([[value]]);
        }
        app.unmount();
        app = null;
        activated.mockClear();
        window.dispatchEvent(new Event('extension-activate'));
        expect(activated).not.toHaveBeenCalled();
    });

    it('keeps an empty-result Blade header interactive after repeated refreshes with one handler', async () => {
        const header = `<h3>Welcome coupon</h3><button data-list-boolean="Setting_1" data-list-name="value" data-url="/settings/1" aria-checked="false">Enabled</button>
            <input data-list-value="Setting_2" data-list-name="value" data-url="/settings/2" value="10">`;
        const payload = data({ rows: [], extensions: { header: { kind: 'blade', html: header } } });
        await mount(response(payload));
        for (let index = 0; index < 3; index++) {
            expect(document.querySelector('h3').textContent).toBe('Welcome coupon');
            fetch.mockResolvedValueOnce(Response.json({ status: 'OK', msg: 'Saved' }));
            click('[data-list-boolean]');
            await vi.waitFor(() => expect(document.querySelector('[data-list-boolean]').dataset.pending).toBeUndefined());
            expect(document.querySelector('[data-list-boolean]').getAttribute('aria-checked')).toBe('true');
            fetch.mockResolvedValueOnce(Response.json({ status: 'OK', msg: 'Saved' }));
            document.querySelector('[data-list-value]').dispatchEvent(new Event('change', { bubbles: true }));
            await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(3 + index * 3));
            expect(JSON.parse(fetch.mock.lastCall[1].body)).toEqual({ field: 'value', value: '10' });
            fetch.mockResolvedValueOnce(response(payload));
            submit();
            await settled();
        }
        expect(fetch).toHaveBeenCalledTimes(10);
        const headerRoot = document.querySelector('[data-admin-list-extension]');
        const toggle = headerRoot.querySelector('[data-list-boolean]');
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Save rejected' }, { status: 422 }));
        toggle.click();
        expect(toggle.getAttribute('aria-checked')).toBe('true');
        await vi.waitFor(() => expect(toggle.dataset.pending).toBeUndefined());
        expect(toggle.getAttribute('aria-checked')).toBe('false');

        fetch.mockResolvedValueOnce(new Response('List failed', { status: 500 }));
        submit();
        await settled();
        expect(document.querySelector('[data-admin-list-extension]')).toBe(headerRoot);
        expect(document.querySelector('[role="alert"]')).not.toBeNull();
        app.unmount();
        app = null;
        toggle.click();
        headerRoot.querySelector('input').dispatchEvent(new Event('change', { bubbles: true }));
        await nextTick();
        expect(fetch).toHaveBeenCalledTimes(12);
    });
    it('renders authorized rows, page-local groups and mobile roles without compiling record data or Blade', async () => {
        await mount();

        expect(fetch).toHaveBeenCalledWith('/private/api/list/shared?title=Oak', expect.objectContaining({
            headers: expect.objectContaining({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }), redirect: 'error',
        }));
        expect(document.querySelector('h1').textContent).toBe('<b>Authorized label</b>');
        expect(document.querySelector('.list-count').textContent).toBe('30');
        expect(document.getElementById('row_9007199254740993')).not.toBeNull();
        expect(document.querySelector('[data-list-column="title"]').textContent).toBe('<b>Oak {{ dangerous() }}</b>');
        expect(document.querySelector('.list-mobile-summary').textContent).toContain('<b>Oak {{ dangerous() }}</b>');
        expect(document.querySelector('[data-list-column="title"]').dataset.listMobile).toBe('title');
        expect(document.querySelector('.table-row-group').textContent).toBe('Group A');
        expect(document.querySelector('script, b')).toBeNull();
    });

    it('keeps native Search Field options in config order and sorts enhanced options alphabetically with their empty captions', async () => {
        const options = [{ value: '0', label: 'Zulu' }, { value: '1', label: 'Alpha' }];
        const fields = [
            { ...field('state', 'select', '0', options), placeholder: 'Choose state' },
            { ...field('missing', 'null_check', null, [{ value: 'filled', label: 'Filled' }, { value: 'empty', label: 'Empty' }]), placeholder: 'All' },
            { ...field('category', 'relation', '1', options), placeholder: 'Choose category' },
            { ...field('enhanced', 'relation', null, options), enhanced: true, placeholder: 'Choose enhanced' },
        ];
        await mount(response(data({ search: { activeCount: 2, fields } })));

        const state = document.querySelector('#vue-search-state');
        expect(state.tagName).toBe('SELECT');
        expect(state.value).toBe('0');
        expect([...state.options].map(option => [option.value, option.textContent])).toEqual([['', 'Choose state'], ['0', 'Zulu'], ['1', 'Alpha']]);
        expect(document.querySelector('#vue-search-missing').selectedOptions[0].textContent).toBe('All');
        expect(document.querySelector('#vue-search-category').selectedOptions[0].textContent).toBe('Alpha');
        expect(document.querySelector('#vue-search-enhanced').getAttribute('role')).toBe('combobox');
        expect(document.querySelector('#vue-search-enhanced').placeholder).toBe('Choose enhanced');
        click('#vue-search-enhanced');
        await vi.waitFor(() => expect(document.querySelectorAll('[data-slot="multiselect-option"]')).toHaveLength(2));
        expect([...document.querySelectorAll('[data-slot="multiselect-option"]')].map(option => option.textContent.trim())).toEqual(['Alpha', 'Zulu']);
        expect(fetch).toHaveBeenCalledTimes(1);
    });

    it('retains native select drafts on failure and restores their applied values through history', async () => {
        const fields = [field('state', 'select', '0', [{ value: '1', label: 'Yes' }, { value: '0', label: 'No' }]),
            { ...field('missing', 'null_check', null, [{ value: 'filled', label: 'Filled' }, { value: 'empty', label: 'Empty' }]), placeholder: 'All' }];
        const initial = data({ search: { activeCount: 1, fields } });
        await mount(response(initial), '?state=0');
        input('state', '1');
        input('missing', 'empty');
        input('per_page', '5');
        fetch.mockResolvedValueOnce(new Response('Failed', { status: 500 }));
        submit();
        await settled();
        expect(Object.fromEntries(new URL(fetch.mock.lastCall[0]).searchParams)).toEqual({ per_page: '5', state: '1', missing: 'empty' });
        expect(document.querySelector('[name="state"]').value).toBe('1');
        expect(document.querySelector('[name="missing"]').value).toBe('empty');
        expect(document.querySelector('[name="per_page"]').value).toBe('5');
        expect(window.location.search).toBe('?state=0');

        fetch.mockResolvedValueOnce(response(data({ search: { activeCount: 2, fields: [{ ...fields[0], value: '1' }, { ...fields[1], value: 'empty' }] }, pagination: { ...initial.pagination, perPage: 5 } })));
        submit();
        await settled();
        expect(document.querySelector('[name="state"]').value).toBe('1');
        fetch.mockResolvedValueOnce(response(initial));
        window.history.back();
        await vi.waitFor(() => expect(document.querySelector('[name="state"]').value).toBe('0'));
        await settled();
        expect(document.querySelector('[name="missing"]').selectedOptions[0].textContent).toBe('All');
        expect(document.querySelector('[name="per_page"]').value).toBe('25');
    });

    it('applies all Search Fields and page size only on confirmation, resets page and keeps drafts after failure', async () => {
        await mount(response(), '?title=Oak&page=2');
        input('title', 'Pine');
        input('per_page', '5');
        await nextTick();
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(window.location.search).toBe('?title=Oak&page=2');
        expect(document.querySelector('[data-list-column="title"]').textContent).toContain('Oak');

        fetch.mockResolvedValueOnce(new Response('Failed', { status: 500 }));
        submit();
        await settled();
        const alert = document.querySelector('[role="alert"]');
        expect(document.querySelectorAll('[role="alert"]')).toHaveLength(1);
        expect(alert.compareDocumentPosition(document.querySelector('table')) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
        expect(document.querySelector('[name="title"]').value).toBe('Pine');
        expect(window.location.search).toBe('?title=Oak&page=2');
        expect(document.querySelector('.list-count').textContent).toBe('30');

        fetch.mockResolvedValueOnce(response(data({ search: { activeCount: 1, fields: [field('title', 'text', 'Pine')] }, rows: [],
            pagination: { ...data().pagination, total: 0, currentPage: 1, lastPage: 1, perPage: 5, from: null, to: null } })));
        submit();
        await settled();
        expect(new URL(fetch.mock.lastCall[0], window.location.href).searchParams.get('page')).toBeNull();
        expect(window.location.search).toBe('?per_page=5&title=Pine');
        expect(document.querySelector('.list-count').textContent).toBe('0');
        expect(document.querySelector('table')).toBeNull();
        expect(document.body.textContent).toContain('No item found');
        expect(document.querySelector('[role="alert"]')).toBeNull();
    });

    it('navigates numbered pages with 25 + 5 records and exposes six pages at size 5', async () => {
        const rows = Array.from({ length: 30 }, (_, index) => ({ ...data().rows[0], id: String(index + 1), opensGroup: false, cells: [cell('id', String(index + 1)), cell('title', `Example ${index + 1}`)] }));
        await mount(response(data({ rows: rows.slice(0, 25) })));
        expect(document.querySelectorAll('tbody tr')).toHaveLength(25);
        expect(document.querySelector('nav').textContent).toContain('Showing 1 to 25 of 30 results');
        fetch.mockResolvedValueOnce(response(data({ rows: rows.slice(25), pagination: { ...data().pagination, currentPage: 2, from: 26, to: 30 } })));
        click('a[aria-label="Go to page 2"]');
        await settled();
        expect(document.querySelectorAll('tbody tr')).toHaveLength(5);
        expect(document.querySelector('[aria-current="page"]').textContent).toBe('2');
        expect(window.location.search).toBe('?title=Oak&page=2');

        input('per_page', '5');
        fetch.mockResolvedValueOnce(response(data({ rows: rows.slice(0, 5), pagination: { ...data().pagination, perPage: 5, lastPage: 6, to: 5 } })));
        submit();
        await settled();
        expect(document.querySelector('nav').textContent).toContain('Showing 1 to 5 of 30 results');
        expect([...document.querySelectorAll('nav .hidden.list-page-link')].map(link => link.textContent)).toEqual(['1', '2', '3', '4', '5', '6']);
        expect(new URL(document.querySelector('a[aria-label="Go to page 6"]').href).searchParams.get('per_page')).toBe('5');
    });

    it('builds previous and next links from the applied list URL', async () => {
        await mount(response(data({ pagination: { ...data().pagination, currentPage: 2, lastPage: 3 } })), '?title=Oak&page=2');

        const target = (selector) => {
            const url = new URL(document.querySelector(selector).href);
            return `${url.pathname}${url.search}`;
        };
        expect(target('a[rel="prev"]')).toBe(`${pageUrl}?title=Oak&page=1`);
        expect(target('a[rel="next"]')).toBe(`${pageUrl}?title=Oak&page=3`);
    });

    it.each([
        ['Ctrl', { ctrlKey: true }], ['Meta', { metaKey: true }], ['Shift', { shiftKey: true }],
        ['Alt', { altKey: true }], ['middle', { button: 1 }], ['secondary', { button: 2 }],
    ])('leaves %s clicks native on every pagination and sort anchor', async (_name, modifiers) => {
        await mount(response(data({ pagination: { ...data().pagination, currentPage: 2, lastPage: 3 } })), '?title=Oak&page=2');
        const push = vi.spyOn(window.history, 'pushState');
        const appliedUrl = window.location.href;
        const selectors = ['a[rel="prev"]', 'a[rel="next"]', 'a[aria-label="Go to page 3"]', 'th a[aria-label="Sort by title, ascending"]', '[role="group"] a[aria-label="Sort by title, ascending"]'];
        // Shift+click on a header adds a secondary sort, so only the header link stops being native for Shift.
        for (const selector of selectors.filter(selector => !(modifiers.shiftKey && selector.startsWith('th ')))) {
            const link = document.querySelector(selector);
            const event = new MouseEvent('click', { bubbles: true, cancelable: true, ...modifiers });
            let intercepted;
            document.addEventListener('click', event => {
                intercepted = event.defaultPrevented;
                // Stop happy-dom's native same-tab navigation after observing the application's handler.
                event.preventDefault();
            }, { once: true });
            link.dispatchEvent(event);
            expect(intercepted).toBe(false);
        }
        await nextTick();
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(push).not.toHaveBeenCalled();
        expect(window.location.href).toBe(appliedUrl);
        expect(document.querySelector('[data-list-column="title"]').textContent).toContain('Oak');
    });

    it.each(['a[rel="prev"]', 'a[rel="next"]', 'a[aria-label="Go to page 3"]', 'th a[aria-label="Sort by title, ascending"]', '[role="group"] a[aria-label="Sort by title, ascending"]'])('navigates asynchronously for ordinary primary clicks on %s', async (selector) => {
        await mount(response(data({ pagination: { ...data().pagination, currentPage: 2, lastPage: 3 } })), '?title=Oak&page=2');
        const link = document.querySelector(selector);
        const destination = link.href;
        fetch.mockResolvedValueOnce(response());
        const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0 });
        link.dispatchEvent(event);
        expect(event.defaultPrevented).toBe(true);
        await settled();
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(window.location.href).toBe(destination);
        expect(new URL(fetch.mock.lastCall[0]).search).toBe(new URL(destination).search);
    });

    it('preserves applied query when sorting on desktop and mobile, independently of drafts', async () => {
        await mount(response(), '?title=Oak&page=2&per_page=5');
        input('title', 'Unconfirmed');
        const sorted = data({ columns: [column('id'), sortedColumn(column('title', 'text', 'title'), 'asc')] });
        fetch.mockResolvedValueOnce(response(sorted));
        click('th a[aria-label="Sort by title, ascending"]');
        await settled();
        expect(window.location.search).toBe('?title=Oak&page=2&per_page=5&orderBy=title&orderType=asc');
        expect(document.querySelector('th[aria-sort="ascending"]').textContent).toContain('title');
        expect(document.querySelector('[name="title"]').value).toBe('Oak');

        fetch.mockResolvedValueOnce(response(data({ columns: [column('id'), sortedColumn(column('title', 'text', 'title'), 'desc')] })));
        click('[role="group"] a[aria-label="Sort by title, descending"]');
        await settled();
        expect(window.location.search).toBe('?title=Oak&page=2&per_page=5&orderBy=title&orderType=desc');
        expect(document.querySelector('th[aria-sort="descending"]')).not.toBeNull();
        expect(document.querySelector('#vue-list-sort')).toBeNull();
    });

    it('cycles a column through asc, desc and the configured default, and starts another column at asc', async () => {
        const columns = (title = null, id = null) => [sortedColumn(column('id'), id, id && 1), sortedColumn(column('title', 'text', 'title'), title, title && 1), { ...column('image', 'image'), orderable: false }];
        await mount(response(data({ columns: columns() })), '?title=Oak');
        const header = key => document.querySelectorAll('thead th')[['id', 'title', 'image'].indexOf(key)];
        const chip = label => [...document.querySelectorAll('[role="group"] a')].find(link => link.textContent.trim() === label);
        expect(header('title').getAttribute('aria-sort')).toBeNull();
        expect(header('title').querySelector('i').className).toContain('fa-sort');
        expect(header('image').querySelector('a, i')).toBeNull();
        expect(header('image').textContent.trim()).toBe('image');
        expect([...document.querySelectorAll('[role="group"] a')].map(link => link.textContent.trim())).toEqual(['id', 'title']);

        const steps = [
            ['Sort by title, ascending', columns('asc'), 'ascending', '?title=Oak&orderBy=title&orderType=asc', 'fa-arrow-up'],
            ['Sort by title, descending', columns('desc'), 'descending', '?title=Oak&orderBy=title&orderType=desc', 'fa-arrow-down'],
            ['Clear sort by title, default order', columns(), null, '?title=Oak', 'fa-sort'],
        ];
        for (const [label, next, ariaSort, search, icon] of steps) {
            fetch.mockResolvedValueOnce(response(data({ columns: next })));
            expect(chip('title').getAttribute('aria-label')).toBe(label);
            click(`th a[aria-label="${label}"]`);
            await settled();
            expect(window.location.search).toBe(search);
            expect(header('title').getAttribute('aria-sort')).toBe(ariaSort);
            expect(header('title').querySelector('i').className).toContain(icon);
            expect(chip('title').classList.contains('bg-accent')).toBe(ariaSort !== null);
        }

        fetch.mockResolvedValueOnce(response(data({ columns: columns('desc') })));
        click('th a[aria-label="Sort by title, ascending"]');
        await settled();
        fetch.mockResolvedValueOnce(response(data({ columns: columns(null, 'asc') })));
        click('th a[aria-label="Sort by id, ascending"]');
        await settled();
        expect(window.location.search).toBe('?title=Oak&orderBy=id&orderType=asc');
        expect(chip('id').getAttribute('aria-label')).toBe('Sort by id, descending');
        expect(chip('title').getAttribute('aria-label')).toBe('Sort by title, ascending');
    });

    it('drops an ordering parameter under any bracket key when a header sets a new sort', async () => {
        await mount(response(data({ columns: [column('id'), sortedColumn(column('title'), 'desc', 1)] })), '?title=Oak&orderBy%5Bx%5D=title&orderType%5Bx%5D=desc');

        fetch.mockResolvedValueOnce(response(data({ columns: [sortedColumn(column('id'), 'asc', 1), column('title')] })));
        click('th a[aria-label="Sort by id, ascending"]');
        await settled();

        expect(window.location.search).toBe('?title=Oak&orderBy=id&orderType=asc');
    });

    it('adds, flips and removes a secondary sort with Shift+click, and a plain click returns to one sort', async () => {
        const columns = (...sorts) => ['id', 'title', 'sort'].map(key => {
            const index = sorts.findIndex(([sortKey]) => sortKey === key);
            return index === -1 ? column(key) : sortedColumn(column(key), sorts[index][1], index + 1);
        });
        await mount(response(data({ columns: columns(['title', 'asc']) })), '?title=Oak&orderBy=title&orderType=asc');
        const header = key => document.querySelectorAll('thead th')[['id', 'title', 'sort'].indexOf(key)];
        const rank = key => header(key).querySelector('a span')?.textContent ?? null;
        /** The screen-reader priority the header link points to with aria-describedby. */
        const priority = key => document.getElementById(header(key).querySelector('a').getAttribute('aria-describedby'))?.textContent ?? null;
        const shiftClick = key => header(key).querySelector('a').dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, shiftKey: true }));
        const search = () => decodeURIComponent(window.location.search);
        expect(rank('title')).toBeNull();
        expect(priority('title')).toBeNull();

        const steps = [
            ['sort', columns(['title', 'asc'], ['sort', 'asc']), '?title=Oak&orderBy[]=title&orderType[]=asc&orderBy[]=sort&orderType[]=asc', { title: '1', sort: '2' }],
            ['sort', columns(['title', 'asc'], ['sort', 'desc']), '?title=Oak&orderBy[]=title&orderType[]=asc&orderBy[]=sort&orderType[]=desc', { title: '1', sort: '2' }],
            ['id', columns(['title', 'asc'], ['sort', 'desc'], ['id', 'asc']), '?title=Oak&orderBy[]=title&orderType[]=asc&orderBy[]=sort&orderType[]=desc&orderBy[]=id&orderType[]=asc', { title: '1', sort: '2', id: '3' }],
            ['sort', columns(['title', 'asc'], ['id', 'asc']), '?title=Oak&orderBy[]=title&orderType[]=asc&orderBy[]=id&orderType[]=asc', { title: '1', sort: null, id: '2' }],
            ['id', columns(['title', 'asc'], ['id', 'desc']), '?title=Oak&orderBy[]=title&orderType[]=asc&orderBy[]=id&orderType[]=desc', { title: '1', sort: null, id: '2' }],
            ['id', columns(['title', 'asc']), '?title=Oak&orderBy=title&orderType=asc', { title: null, sort: null, id: null }],
        ];
        for (const [key, next, expected, ranks] of steps) {
            fetch.mockResolvedValueOnce(response(data({ columns: next })));
            shiftClick(key);
            await settled();
            expect(search()).toBe(expected);
            expect(decodeURIComponent(new URL(fetch.mock.lastCall[0]).search)).toBe(expected);
            for (const [rankedKey, expectedRank] of Object.entries(ranks)) {
                expect(rank(rankedKey)).toBe(expectedRank);
                expect(priority(rankedKey)).toBe(expectedRank && `priority ${expectedRank}`);
            }
        }

        fetch.mockResolvedValueOnce(response(data({ columns: columns(['title', 'asc'], ['sort', 'asc']) })));
        shiftClick('sort');
        await settled();
        expect(document.querySelectorAll('thead th[aria-sort]')).toHaveLength(1);
        expect(header('title').getAttribute('aria-sort')).toBe('ascending');
        expect(header('sort').querySelector('a').getAttribute('aria-label')).toBe('Sort by sort, descending');
        fetch.mockResolvedValueOnce(response(data({ columns: columns(['sort', 'desc']) })));
        click('th a[aria-label="Sort by sort, descending"]');
        await settled();
        expect(search()).toBe('?title=Oak&orderBy=sort&orderType=desc');
        expect(rank('sort')).toBeNull();
    });

    it('makes the mobile chip row multi-sort: a tap adds an unsorted column, flips a sorted one, then removes it', async () => {
        const columns = (...sorts) => ['id', 'title'].map(key => {
            const index = sorts.findIndex(([sortKey]) => sortKey === key);
            return index === -1 ? column(key) : sortedColumn(column(key), sorts[index][1], index + 1);
        });
        await mount(response(data({ columns: columns(['title', 'desc']) })), '?title=Oak&orderBy%5B0%5D=title&orderType%5B0%5D=desc');
        const chip = key => document.querySelector(`#vue-list-sort-chip-${key}`);
        const rank = key => chip(key).querySelector('span')?.textContent ?? null;
        const priority = key => document.getElementById(chip(key).getAttribute('aria-describedby'))?.textContent ?? null;
        const search = () => decodeURIComponent(window.location.search);
        expect(chip('id').getAttribute('aria-label')).toBe('Sort by id, ascending');
        expect(chip('title').getAttribute('aria-label')).toBe('Clear sort by title, default order');

        const steps = [
            ['id', columns(['title', 'desc'], ['id', 'asc']), '?title=Oak&orderBy[]=title&orderType[]=desc&orderBy[]=id&orderType[]=asc', { title: '1', id: '2' }, 'Sort by id, descending'],
            ['id', columns(['title', 'desc'], ['id', 'desc']), '?title=Oak&orderBy[]=title&orderType[]=desc&orderBy[]=id&orderType[]=desc', { title: '1', id: '2' }, 'Remove id from the sort'],
            ['title', columns(['id', 'desc']), '?title=Oak&orderBy=id&orderType=desc', { title: null, id: null }, 'Clear sort by id, default order'],
        ];
        for (const [key, next, expected, ranks, idLabel] of steps) {
            fetch.mockResolvedValueOnce(response(data({ columns: next })));
            click(`#vue-list-sort-chip-${key}`);
            await settled();
            expect(search()).toBe(expected);
            expect(rank('title')).toBe(ranks.title);
            expect(rank('id')).toBe(ranks.id);
            expect(priority('title')).toBe(ranks.title && `priority ${ranks.title}`);
            expect(priority('id')).toBe(ranks.id && `priority ${ranks.id}`);
            expect(chip('id').getAttribute('aria-label')).toBe(idLabel);
        }
    });

    it('keeps the sort chips on the applied order after failure without remounting search drafts', async () => {
        const sorted = data({ columns: [column('id'), sortedColumn(column('title', 'text', 'title'), 'asc')] });
        await mount(response(sorted), '?title=Oak&orderBy=title&orderType=asc');
        input('title', 'Retained draft');
        const draft = document.querySelector('[name="title"]');
        let resolveRequest;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveRequest = resolve; }));
        click('[role="group"] a[aria-label="Sort by title, descending"]');
        await nextTick();
        resolveRequest(new Response('Failed', { status: 500 }));
        await settled();

        expect(new URL(fetch.mock.lastCall[0]).searchParams.get('orderType')).toBe('desc');
        expect(document.querySelector('[role="group"] a[aria-label="Sort by title, descending"]').classList.contains('bg-accent')).toBe(true);
        expect(document.querySelector('th[aria-sort="ascending"]')).not.toBeNull();
        expect(document.querySelector('[name="title"]')).toBe(draft);
        expect(draft.value).toBe('Retained draft');
        expect(window.location.search).toBe('?title=Oak&orderBy=title&orderType=asc');
    });

    it('restores direct URL filters, rows and counts with Back/Forward, including a failed traversal and retry', async () => {
        await mount();
        input('title', 'Pine');
        const pine = data({ search: { activeCount: 1, fields: [field('title', 'text', 'Pine')] },
            rows: [{ ...data().rows[0], cells: [cell('id', '20'), cell('title', 'Pine result')] }],
            pagination: { ...data().pagination, total: 1, lastPage: 1 } });
        fetch.mockResolvedValueOnce(response(pine));
        document.querySelector('[name="title"]').dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
        await settled();
        const pineUrl = window.location.href;
        expect(window.location.search).toBe('?per_page=25&title=Pine');
        expect(document.querySelector('nav')).toBeNull();

        fetch.mockResolvedValueOnce(new Response('Expired', { status: 401 }));
        window.history.back();
        await vi.waitFor(() => expect(document.querySelector('[role="alert"]')).not.toBeNull());
        await vi.waitFor(() => expect(window.location.href).toBe(pineUrl));
        await settled();
        expect(document.querySelector('[data-list-column="title"]').textContent).toBe('Pine result');
        expect(document.querySelector('[name="title"]').value).toBe('Pine');
        expect(document.querySelector('.list-count').textContent).toBe('1');

        fetch.mockResolvedValueOnce(response());
        window.history.back();
        await vi.waitFor(() => expect(document.querySelector('[name="title"]').value).toBe('Oak'));
        await settled();
        expect(window.location.search).toBe('?title=Oak');
        expect(document.querySelector('.list-count').textContent).toBe('30');
        fetch.mockResolvedValueOnce(response(pine));
        window.history.forward();
        await vi.waitFor(() => expect(document.querySelector('[name="title"]').value).toBe('Pine'));
        await settled();
        expect(window.location.href).toBe(pineUrl);

        app.unmount();
        app = null;
        await mount(response(pine), '?per_page=25&title=Pine');
        expect(fetch.mock.lastCall[0]).toBe('/private/api/list/shared?per_page=25&title=Pine');
        expect(document.querySelector('[name="title"]').value).toBe('Pine');
        expect(document.querySelector('[data-list-column="title"]').textContent).toBe('Pine result');
    });

    it('keeps history recovery coherent after remounting on a noninitial history entry', async () => {
        await mount();
        fetch.mockResolvedValueOnce(response());
        click('a[aria-label="Go to page 2"]');
        await settled();
        app.unmount();
        fetch.mockResolvedValueOnce(response());
        app = createApp(AdminListShell, { dataUrl: '/private/api/list/shared?title=Oak&page=2', label: 'Reloaded' });
        app.use(i18n).mount('#shell');
        await settled();
        const reloadedUrl = window.location.href;

        fetch.mockResolvedValueOnce(new Response('Failure', { status: 500 }));
        window.history.back();
        await vi.waitFor(() => expect(document.querySelector('[role="alert"]')).not.toBeNull());
        await vi.waitFor(() => expect(window.location.href).toBe(reloadedUrl));
        await settled();
        expect(document.querySelector('[name="title"]').value).toBe('Oak');
    });

    it.each(['first', 'last'])('ignores obsolete history responses completing %s without releasing the newest overlay', async (completion) => {
        await mount();
        fetch.mockResolvedValueOnce(response());
        click('a[aria-label="Go to page 2"]');
        await settled();
        let resolveBack;
        let resolveForward;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveBack = resolve; }));
        window.history.back();
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(3));
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveForward = resolve; }));
        window.history.forward();
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(4));
        if (completion === 'first') {
            resolveBack(response(data({ rows: [], pagination: { ...data().pagination, total: 0 } })));
            await new Promise(resolve => setTimeout(resolve, 0));
            expect(busy()).toBe('true');
            expect(document.querySelector('.list-count').textContent).toBe('30');
        }
        resolveForward(response(data({ section: { key: 'shared', label: 'Newest result' } })));
        await settled();
        if (completion === 'last') {
            resolveBack(new Response('Obsolete failure', { status: 500 }));
            await new Promise(resolve => setTimeout(resolve, 0));
        }
        expect(document.querySelector('h1').textContent).toBe('Newest result');
        expect(document.querySelector('[role="alert"]')).toBeNull();
        expect(busy()).toBe('false');
        expect(window.location.search).toBe('?title=Oak&page=2');
    });

    it('does not commit a pending request or keep popstate listeners after unmount', async () => {
        await mount();
        let resolveRequest;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveRequest = resolve; }));
        input('title', 'Not applied');
        submit();
        await nextTick();
        const appliedUrl = window.location.href;
        app.unmount();
        app = null;
        resolveRequest(response());
        await new Promise(resolve => setTimeout(resolve, 0));
        window.dispatchEvent(new PopStateEvent('popstate', { state: {} }));
        expect(window.location.href).toBe(appliedUrl);
        expect(document.querySelector('h1')).toBeNull();
        expect(fetch).toHaveBeenCalledTimes(2);
    });

    it('closes selector portals and blocks list pointer/keyboard operations while the outside menu stays usable', async () => {
        await mount(response(data({ search: { activeCount: 1, fields: [{ ...field('category', 'relation', '007', [{ value: '007', label: 'Restored caption' }]), enhanced: true }] } })));
        expect(document.querySelector('[role="combobox"]').value).toBe('Restored caption');
        click('[role="combobox"]');
        await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-content"]')).not.toBeNull());
        let resolveRequest;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveRequest = resolve; }));
        submit();
        await nextTick();
        await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-content"]')).toBeNull());
        expect(document.querySelector('[inert]')).not.toBeNull();
        expect(document.querySelectorAll('[aria-busy] [role="status"][aria-label="Loading…"]')).toHaveLength(1);
        const sort = document.querySelector('a[aria-label="Sort by title, ascending"]');
        const keydown = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
        sort.dispatchEvent(keydown);
        expect(keydown.defaultPrevented).toBe(true);
        click('a[aria-label="Go to page 2"]');
        submit();
        expect(fetch).toHaveBeenCalledTimes(2);
        document.querySelector('#menu').focus();
        expect(document.activeElement.id).toBe('menu');
        expect(document.querySelector('#menu').closest('[inert]')).toBeNull();

        resolveRequest(new Response('Failed', { status: 500 }));
        await settled();
        expect(document.querySelector('[inert]')).toBeNull();
        expect(document.querySelector('[role="combobox"]').value).toBe('Restored caption');
        click('[role="combobox"]');
        await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-content"]')).not.toBeNull());
    });

    it('omits the actions column when no row has authorized actions', async () => {
        await mount(response(data()));
        expect(document.querySelectorAll('tbody tr[id^="row_"]')).toHaveLength(1);
        expect(document.querySelector('th.list-actions, td.list-actions')).toBeNull();
    });

    it('renders editable and read-only standard cell semantics alongside Blade', async () => {
        const columns = [column('active', 'boolean', 'control'), column('inactive', 'boolean'), column('missing', 'boolean'),
            column('color', 'color'), column('locale', 'locale'), column('image', 'relation_image', 'media'), column('file', 'upload'),
            column('relation', 'relation'), column('many', 'relation'), column('date', 'date'), column('sort', 'editable'), column('readonly', 'readonly')];
        const cells = [cell('active', true, { edit: { url: '/do-not-mutate', method: 'PATCH', field: 'is_active' } }), cell('inactive', false), cell('missing', null),
            cell('color', '#ff0000'), cell('locale', 'it', { url: '/client/flags/it.png' }),
            cell('image', 'photo.jpg', { thumbnail: '/thumb.jpg', url: '/photo.jpg' }), cell('file', 'report.pdf', { url: '/report.pdf' }),
            cell('relation', '007', { options: [{ value: '007', label: '<b>Relation caption</b>' }] }), cell('many', ['First', null, 'Last']),
            cell('date', '18-10-2026'), cell('sort', '00012'), { column: 'readonly', kind: 'blade', html: '<span data-readonly>Readonly</span>' }];
        await mount(response(data({ columns, rows: [{ ...data().rows[0], cells }] })));
        expect(document.querySelector('[data-list-column="active"] [role="switch"]').getAttribute('aria-checked')).toBe('true');
        expect(document.querySelector('[data-list-column="inactive"] .bool-off').getAttribute('aria-label')).toBe('Inactive');
        expect(document.querySelector('[data-list-column="missing"]').textContent).toBe('');
        expect(document.querySelector('[data-list-column="color"] .color').style.backgroundColor).toBe('#ff0000');
        expect(document.querySelector('.flag').getAttribute('src')).toBe('/client/flags/it.png');
        expect(document.querySelector('[data-list-column="image"] .img-thumb').getAttribute('src')).toBe('/thumb.jpg');
        expect(document.querySelector('a[download]').getAttribute('href')).toBe('/report.pdf');
        expect(document.querySelector('[data-list-column="relation"]').textContent).toBe('<b>Relation caption</b>');
        expect([...document.querySelectorAll('[data-list-column="many"] .badge')].map(item => item.textContent)).toEqual(['First', '', 'Last']);
        expect(document.querySelector('[data-list-column="date"]').textContent).toBe('18-10-2026');
        expect(document.querySelector('[data-list-column="sort"]').textContent).toBe('00012');
        expect(document.querySelector('[data-list-column="active"]').dataset.listMobile).toBe('control');
        expect(document.querySelector('[data-readonly]').textContent).toBe('Readonly');
        expect(document.querySelector('b, [data-list-boolean], [data-list-value]')).toBeNull();
    });

    it('keeps suggest requests independent, confirms all Search Fields and restores selected captions through history', async () => {
        const fields = [field('title', 'text', 'Oak'), field('quantity', 'number', '0'), field('exact', 'integer', '001'),
            field('day', 'date', '2026-10-18'), field('from_date', 'date_range', '18-10-2026'), field('to_date', 'date_range', '20-10-2026'),
            field('state', 'select', '0', [{ value: '0', label: 'No' }, { value: '1', label: 'Yes' }]),
            field('missing', 'null_check', 'empty', [{ value: 'empty', label: 'Empty' }]),
            { ...field('article', 'suggest', '007', [{ value: '007', label: 'Oak caption' }]), suggestUrl: '/private/suggest' }];
        await mount(response(data({ search: { activeCount: 9, fields } })));
        expect(document.querySelector('#vue-search-article').value).toBe('Oak caption');
        expect(document.querySelector('#vue-search-state').selectedOptions[0].textContent).toBe('No');
        expect(document.querySelector('[name="exact"]').value).toBe('001');
        expect(document.querySelector('[name="from_date"]').value).toBe('18-10-2026');
        fetch.mockResolvedValueOnce(Response.json([{ id: '9007199254740993', value: 'Pine caption' }]));
        click('#vue-search-article');
        const suggest = document.querySelector('#vue-search-article');
        suggest.value = 'Pine';
        suggest.dispatchEvent(new Event('input', { bubbles: true }));
        await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-option"]')?.textContent).toContain('Pine caption'));
        expect(new URL(fetch.mock.lastCall[0], window.location.href).search).toBe('?q=Pine&section=shared&field=article');
        expect(window.location.search).toBe('?title=Oak');
        expect(document.querySelector('.list-count').textContent).toBe('30');
        click('[data-slot="multiselect-option"]');
        await nextTick();
        input('title', 'Pine');
        const restoredFields = fields.map(item => item.key === 'article' ? { ...item, value: '9007199254740993', options: [{ value: '9007199254740993', label: 'Pine caption' }] } : item.key === 'title' ? { ...item, value: 'Pine' } : item);
        fetch.mockResolvedValueOnce(response(data({ search: { activeCount: 9, fields: restoredFields } })));
        submit();
        await settled();
        const query = new URLSearchParams(window.location.search);
        expect(Object.fromEntries(query)).toEqual({ per_page: '25', title: 'Pine', quantity: '0', exact: '001', day: '2026-10-18', from_date: '18-10-2026', to_date: '20-10-2026', state: '0', missing: 'empty', article: '9007199254740993' });
        expect(document.querySelector('#vue-search-article').value).toBe('Pine caption');
        fetch.mockResolvedValueOnce(response(data({ search: { activeCount: 9, fields } })));
        window.history.back();
        await vi.waitFor(() => expect(document.querySelector('#vue-search-article').value).toBe('Oak caption'));
        await settled();
    });

    it.each(['9007199254740993', '00012', '1e2'])('confirms number drafts as the exact input string %s', async (value) => {
        const payload = data({ search: { activeCount: 0, fields: [field('quantity', 'number')] } });
        await mount(response(payload));
        input('quantity', value);
        await nextTick();
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(document.querySelector('[name="quantity"]').value).toBe(value);
        fetch.mockResolvedValueOnce(new Response('Failed', { status: 500 }));
        submit();
        await settled();
        expect(new URL(fetch.mock.lastCall[0]).searchParams.get('quantity')).toBe(value);
        expect(document.querySelector('[name="quantity"]').value).toBe(value);
        expect(window.location.search).toBe('?title=Oak');
    });

    it.each(['network', 'invalid JSON', 'missing payload'])('preserves rows, URL and drafts and releases the overlay after %s failure', async (failure) => {
        await mount();
        if (failure === 'network') { fetch.mockRejectedValueOnce(new TypeError('Offline')); }
        if (failure === 'invalid JSON') { fetch.mockResolvedValueOnce(new Response('<html>Login</html>')); }
        if (failure === 'missing payload') { fetch.mockResolvedValueOnce(response(null)); }
        input('title', 'Draft retained');
        submit();
        await settled();
        expect(document.querySelector('[role="alert"]').textContent.trim()).toBe('Something went wrong');
        expect(document.querySelector('[name="title"]').value).toBe('Draft retained');
        expect(document.querySelector('[data-list-column="title"]').textContent).toContain('Oak');
        expect(window.location.search).toBe('?title=Oak');
        expect(document.querySelector('[inert]')).toBeNull();
    });

    it('does not reload when a failed Forward returns to the already applied URL during a pending Back', async () => {
        await mount();
        fetch.mockResolvedValueOnce(response());
        click('a[aria-label="Go to page 2"]');
        await settled();
        const appliedUrl = window.location.href;
        let resolveBack;
        fetch.mockReturnValueOnce(new Promise(resolve => { resolveBack = resolve; }));
        window.history.back();
        await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(3));
        const traversal = vi.spyOn(window.history, 'go');
        fetch.mockResolvedValueOnce(new Response('Failed', { status: 500 }));
        window.history.forward();
        await vi.waitFor(() => expect(document.querySelector('[role="alert"]')).not.toBeNull());
        await settled();
        resolveBack(response());
        await new Promise(resolve => setTimeout(resolve, 0));
        expect(traversal).not.toHaveBeenCalledWith(0);
        expect(window.location.href).toBe(appliedUrl);
        expect(document.querySelector('.list-count').textContent).toBe('30');
    });

    it('rolls back a failed Forward without overwriting that history entry and allows retry', async () => {
        await mount();
        const secondPage = data({ pagination: { ...data().pagination, currentPage: 2, from: 26, to: 30 } });
        fetch.mockResolvedValueOnce(response(secondPage));
        click('a[aria-label="Go to page 2"]');
        await settled();
        fetch.mockResolvedValueOnce(response());
        window.history.back();
        await vi.waitFor(() => expect(document.querySelector('[aria-current="page"]').textContent).toBe('1'));
        await settled();
        fetch.mockResolvedValueOnce(new Response('Failure', { status: 500 }));
        window.history.forward();
        await vi.waitFor(() => expect(document.querySelector('[role="alert"]')).not.toBeNull());
        await vi.waitFor(() => expect(window.location.search).toBe('?title=Oak'));
        await settled();
        expect(document.querySelector('[aria-current="page"]').textContent).toBe('1');
        fetch.mockResolvedValueOnce(response(secondPage));
        window.history.forward();
        await vi.waitFor(() => expect(document.querySelector('[aria-current="page"]').textContent).toBe('2'));
        await settled();
        expect(window.location.search).toBe('?title=Oak&page=2');
    });

    it.each([
        [1, ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '…', '29', '30']],
        [15, ['1', '2', '…', '12', '13', '14', '15', '16', '17', '18', '…', '29', '30']],
        [30, ['1', '2', '…', '21', '22', '23', '24', '25', '26', '27', '28', '29', '30']],
    ])('renders the baseline numbered window at page %s', async (currentPage, expected) => {
        await mount(response(data({ pagination: { ...data().pagination, currentPage, lastPage: 30, total: 750 } })));
        expect([...document.querySelectorAll('nav .hidden')].map(item => item.textContent)).toEqual(expected);
        expect(document.querySelector('[aria-current="page"]').textContent).toBe(String(currentPage));
    });

    it.each([
        [{ booleanIcons: false, booleanLabels: true, iconSet: 'fa' }, null, 'Active'],
        [{ booleanIcons: true, booleanLabels: false, iconSet: 'mi' }, 'material-icons', 'check'],
        [{ booleanIcons: true, booleanLabels: true, iconSet: 'mdi' }, 'mdi mdi-check', 'Active'],
        [{ booleanIcons: true, booleanLabels: false, iconSet: 'fontello' }, 'icon-check', ''],
        [{ booleanIcons: false, booleanLabels: false, iconSet: 'fa' }, null, ''],
    ])('honors projected boolean presentation %j without losing accessible status', async (presentation, iconClass, caption) => {
        await mount(response(data({ presentation, columns: [column('is_active', 'boolean')], rows: [{ ...data().rows[0], cells: [cell('is_active', true)] }] })));
        const status = document.querySelector('[data-list-column="is_active"] [role="img"]');
        expect(status.getAttribute('aria-label')).toBe('Active');
        expect(status.textContent.trim()).toBe(caption);
        if (iconClass) { expect(status.querySelector('i').className).toBe(iconClass); }
        else { expect(status.querySelector('i')).toBeNull(); }
    });

    it('shows transport failures instead of pretending an empty successful list', async () => {
        await mount(new Response('Unauthorized.', { status: 401 }));
        expect(document.querySelector('[role="alert"]').textContent.trim()).toBe('Something went wrong');
        expect(document.querySelector('.list-count')).toBeNull();
        expect(document.querySelector('h1').textContent).toBe('Initial label');
    });
});
