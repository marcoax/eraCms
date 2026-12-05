import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import { createI18n } from 'vue-i18n';
import GeneratorInputComponent from './GeneratorInputComponent.vue';
import { notifyError } from '../composable/useNotifier';
import en from '../../admin/lang/en.json';

vi.mock('../composable/useNotifier', () => ({ apiNotifier: vi.fn(), notifyError: vi.fn() }));

let app;

function mount(props) {
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(GeneratorInputComponent, props);
	app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
	app.mount(host);
	return host;
}

beforeEach(() => {
	vi.clearAllMocks();
	vi.stubGlobal('fetch', vi.fn());
	window._ADMIN_SERVER_PATH = '/admin';
	window._CURSECTION = 'products';
});
afterEach(() => {
	app?.unmount();
	vi.unstubAllGlobals();
	document.body.innerHTML = '';
	delete window._ADMIN_SERVER_PATH;
	delete window._CURSECTION;
});

it('posts the field, its current value and the page section, never the recipe, then shows the generated value', async () => {
	fetch.mockResolvedValue(new Response(JSON.stringify({ data: 'SKU-0042' })));
	const host = mount({ name: 'code', inputText: 'SKU', placeholder: 'Code', data: { length: 500 } });
	await nextTick();
	const input = host.querySelector('input[name="code"]');
	expect(input.value).toBe('SKU');
	expect(input.placeholder).toBe('Code');

	host.querySelector('button[aria-label="Genera"]').click();

	expect(fetch).toHaveBeenCalledWith('/admin/api/services/generator', expect.objectContaining({ method: 'POST', body: JSON.stringify({ section: 'products', field: 'code', value: 'SKU' }) }));
	await vi.waitFor(() => expect(input.value).toBe('SKU-0042'));
});

it('labels the generate button from the field data', async () => {
	const host = mount({ name: 'password', data: { label: 'Generate password' } });
	await nextTick();

	expect(host.querySelector('button[aria-label="Generate password"]')).not.toBeNull();
});

it('preserves the current field value when generation is rejected', async () => {
	fetch.mockResolvedValue(new Response(JSON.stringify({ status: 'KO', msg: 'Generation rejected', data: 'WRONG' })));
	const host = mount({ name: 'code', inputText: 'SKU' });

	host.querySelector('button[aria-label="Genera"]').click();
	await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Generation rejected'));

	expect(host.querySelector('input').value).toBe('SKU');
	expect(notifyError).toHaveBeenCalledOnce();
});
