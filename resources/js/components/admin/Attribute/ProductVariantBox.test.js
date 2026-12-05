import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, h } from 'vue';
import mitt from 'mitt';
import ProductVariantBox from './ProductVariantBox.vue';
import { notifyConfirm, notifyError } from '../../composable/useNotifier';

vi.mock('../../composable/useNotifier', () => ({ apiNotifier: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));
vi.mock('vue-i18n', async (importOriginal) => ({
    ...await importOriginal(),
    useI18n: () => ({ t: (key, named) => (named ? `${key}:${named.combination}` : key) }),
}));

const variants = [
    { id: 1, combination: 'Red', combination_path: '20', price: 10, quantity: 2, is_default: 1 },
    { id: 2, combination: 'Blue', combination_path: '21', price: 12, quantity: 5, is_default: 0 },
];

let app;
beforeEach(() => {
    vi.clearAllMocks();
    vi.stubGlobal('emitterHub', mitt());
    vi.stubGlobal('fetch', vi.fn().mockImplementation(async () => new Response(JSON.stringify({ data: structuredClone(variants) }))));
    window._ADMIN_SERVER_PATH = '/admin';
    document.body.innerHTML = '<div id="host"></div>';
    app = createApp({ render: () => h(ProductVariantBox, { product: { id: 42 } }) });
    app.config.globalProperties.$t = (key, named) => (named ? `${key}:${named.combination}` : key);
    app.mount('#host');
});
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    delete window._ADMIN_SERVER_PATH;
});

const rows = () => [...document.querySelectorAll('tbody tr')].map(row => row.cells[0].textContent.trim());
const deleteButton = name => document.querySelector(`button[aria-label="admin.label.delete: ${name}"]`);

const respond = (status, body) => fetch.mockResolvedValue(new Response(JSON.stringify(body), { status }));

it('asks for confirmation and removes the row once the server deleted the variant', async () => {
    await vi.waitFor(() => expect(rows()).toEqual(['Red', 'Blue']));
    notifyConfirm.mockResolvedValue({ isConfirmed: true });
    respond(200, { status: 'OK' });

    deleteButton('Blue').click();

    await vi.waitFor(() => expect(rows()).toEqual(['Red']));
    expect(notifyConfirm).toHaveBeenCalledWith(
        'product_variants.delete_combination',
        '<p>product_variants.delete_combination_message:Blue</p>',
        'admin.label.btn_yes',
        'admin.label.btn_no',
        { text: '', destructive: true },
    );
    expect(fetch).toHaveBeenCalledWith('/admin/api/advanced-product/product/42/variant/2', expect.objectContaining({ method: 'DELETE' }));
});

it('keeps the row and sends nothing when the operator declines', async () => {
    await vi.waitFor(() => expect(rows()).toEqual(['Red', 'Blue']));
    notifyConfirm.mockResolvedValue({ isConfirmed: false });

    deleteButton('Blue').click();
    await vi.waitFor(() => expect(notifyConfirm).toHaveBeenCalled());
    await new Promise(resolve => setTimeout(resolve));

    expect(fetch).toHaveBeenCalledTimes(1);
    expect(rows()).toEqual(['Red', 'Blue']);
    expect(notifyError).not.toHaveBeenCalled();
});

it('escapes the combination label in the confirmation markup', async () => {
    respond(200, { data: [{ ...variants[0], combination: '<img src=x onerror=alert(1)>' }] });
    emitterHub.emit('reload-combination');
    await vi.waitFor(() => expect(rows()).toEqual(['<img src=x onerror=alert(1)>']));
    notifyConfirm.mockResolvedValue({ isConfirmed: false });

    document.querySelector('.list-actions .btn-outline-danger').click();

    await vi.waitFor(() => expect(notifyConfirm.mock.calls[0][1]).toBe('<p>product_variants.delete_combination_message:&lt;img src=x onerror=alert(1)&gt;</p>'));
});

it('shows the server error when the delete fails', async () => {
    await vi.waitFor(() => expect(rows()).toEqual(['Red', 'Blue']));
    notifyConfirm.mockResolvedValue({ isConfirmed: true });
    respond(403, { status: 'KO', msg: 'Not allowed' });

    deleteButton('Blue').click();

    await vi.waitFor(() => expect(document.body.textContent).toContain('Not allowed'));
    expect(rows()).toEqual(['Red', 'Blue']);
    expect(notifyError).not.toHaveBeenCalled();
});

it('reloads the variants after a generation', async () => {
    await vi.waitFor(() => expect(rows()).toEqual(['Red', 'Blue']));
    respond(200, { data: [...structuredClone(variants), { id: 3, combination: 'Green', combination_path: '22', price: 9, quantity: 0, is_default: 0 }] });

    emitterHub.emit('reload-combination');

    await vi.waitFor(() => expect(rows()).toEqual(['Red', 'Blue', 'Green']));
});

it('preserves rendered variants when a reload fails', async () => {
    await vi.waitFor(() => expect(rows()).toEqual(['Red', 'Blue']));
    respond(200, { status: 'KO', msg: 'Variants unavailable', data: [] });

    emitterHub.emit('reload-combination');

    await vi.waitFor(() => expect(document.body.textContent).toContain('Variants unavailable'));
    expect(rows()).toEqual(['Red', 'Blue']);
    expect(notifyError).not.toHaveBeenCalled();
});
