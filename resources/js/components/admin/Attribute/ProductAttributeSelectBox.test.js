import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, h, nextTick } from 'vue';
import mitt from 'mitt';
import ProductAttributeSelectBox from './ProductAttributeSelectBox.vue';
import { notifyError } from '../../composable/useNotifier';

vi.mock('../../composable/useNotifier', () => ({ notifyError: vi.fn() }));
vi.mock('vue-i18n', async (importOriginal) => ({ ...await importOriginal(), useI18n: () => ({ t: (key, named) => (named ? `${key}:${named.count}` : key) }) }));

let app;
let submit;
function mount(variants = []) {
    app?.unmount();
    document.body.innerHTML = '<form><div id="host"></div></form>';
    document.querySelector('form').addEventListener('submit', submit);
    app = createApp({ render: () => h(ProductAttributeSelectBox, { productId: 42, variants }) });
    app.config.globalProperties.$t = (key, named) => (named ? `${key}:${named.count}` : key);
    app.mount('#host');
}
beforeEach(async () => {
    vi.clearAllMocks();
    vi.stubGlobal('fetch', vi.fn());
    vi.stubGlobal('emitterHub', mitt());
    window._ADMIN_SERVER_PATH = '/admin';
    submit = vi.fn(event => event.preventDefault());
    mount();
    await nextTick();
});
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    delete window._ADMIN_SERVER_PATH;
});

const attribute = { id: 11, group_id: 7, group: 'Size', name: 'Large' };
async function selectAttribute(item = attribute) {
    emitterHub.emit('update-item-group', { item, checked: true });
    await nextTick();
}
const generateButton = () => document.querySelector('button:not([aria-label])');

it('removes a selected attribute without changing the hash or submitting the product form', async () => {
    const unset = vi.fn();
    emitterHub.on('unset-attribute', unset);
    await selectAttribute();
    const hash = window.location.hash;

    const remove = document.querySelector('button[aria-label]');
    remove.focus();
    expect(document.activeElement).toBe(remove);
    remove.click();
    await nextTick();

    expect(document.querySelector('button[aria-label]')).toBeNull();
    expect(unset).toHaveBeenCalledWith(attribute);
    expect(window.location.hash).toBe(hash);
    expect(submit).not.toHaveBeenCalled();
});

it('generates once while pending and resets selected attributes after success without submitting the form', async () => {
    let resolve;
    fetch.mockReturnValue(new Promise(done => { resolve = done; }));
    const reload = vi.fn();
    emitterHub.on('reload-combination', reload);
    await selectAttribute();
    const generate = generateButton();

    generate.click();
    await nextTick();
    expect(generate.getAttribute('aria-disabled')).toBe('true');
    generate.click();
    expect(fetch).toHaveBeenCalledTimes(1);
    const [url, { body: payload }] = fetch.mock.calls[0];
    expect(url).toBe('/admin/api/advanced-product/product/42/generate_variant');
    expect(payload.getAll('options[7][]')).toEqual(['11']);

    resolve(new Response(JSON.stringify({ status: 'OK' })));
    await vi.waitFor(() => expect(generate.hasAttribute('aria-disabled')).toBe(false));
    expect(document.querySelector('button[aria-label]')).toBeNull();
    expect(reload).toHaveBeenCalledOnce();
    expect(submit).not.toHaveBeenCalled();
});

it('keeps the selection and re-enables generation after a failed request', async () => {
    fetch.mockResolvedValue(new Response(JSON.stringify({ status: 'KO', msg: 'Generation rejected' })));
    await selectAttribute();
    const generate = generateButton();

    generate.click();
    await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Generation rejected'));
    await nextTick();

    expect(generate.hasAttribute('aria-disabled')).toBe(false);
    expect(document.querySelector('button[aria-label]')).not.toBeNull();
    expect(notifyError).toHaveBeenCalledOnce();
    expect(submit).not.toHaveBeenCalled();
});

it('counts the cross-group combinations Generate will create, skipping those the product already has', async () => {
    mount([{ id: 1, combination_path: '20_11' }]);
    await nextTick();
    expect(generateButton().textContent.trim()).toBe('product_variants.generate');

    await selectAttribute();
    await selectAttribute({ id: 12, group_id: 7, group: 'Size', name: 'Small' });
    await selectAttribute({ id: 20, group_id: 9, group: 'Colour', name: 'Red' });
    await selectAttribute({ id: 21, group_id: 9, group: 'Colour', name: 'Blue' });

    // 2 sizes x 2 colours, minus Large/Red (path 20_11, ordered by group position).
    expect(generateButton().textContent.trim()).toBe('product_variants.generate_count:3');
    expect(document.querySelector('[role="status"]').textContent.trim()).toBe('');
});

it('tells the user when every selected combination already exists', async () => {
    mount([{ id: 1, combination_path: '11' }]);
    await nextTick();
    await selectAttribute();

    expect(generateButton().textContent.trim()).toBe('product_variants.generate');
    expect(document.querySelector('[role="status"]').textContent.trim()).toBe('product_variants.combinations_already_exist');
});
