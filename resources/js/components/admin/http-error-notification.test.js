import { readFileSync } from 'node:fs';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp } from 'vue';


const toastError = vi.hoisted(() => vi.fn());

vi.mock('vue-sonner', () => ({ toast: Object.assign(vi.fn(), { error: toastError }), Toaster: { render: () => null } }));
vi.mock('vue-sonner/style.css', () => ({}));

/** Mounts the component and starts its request: SideBar fetches on mount, the generator on click. */
const trigger = async ({ importComponent, props, start }) => {
	const component = (await importComponent()).default;
	return { run: async () => {
		const host = document.createElement('div');
		document.body.append(host);
		app = createApp(component, props);
		app.config.globalProperties.$t = key => key;
		app.mount(host);
		start?.(host);
		await vi.waitFor(() => expect(toastError).toHaveBeenCalled());
	} };
};

let app;

beforeEach(() => {
	vi.resetModules();
	vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
	vi.stubGlobal('_LOCALE', 'en');
	vi.stubGlobal('fetch', vi.fn());
});

afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
	vi.clearAllMocks();
	vi.unstubAllGlobals();
});

describe.each([
	{
		name: 'SideBar',
		importComponent: () => import('./SideBar.vue'),
		client: 'get',
	},
	{
		name: 'GeneratorInputComponent',
		importComponent: () => import('./GeneratorInputComponent.vue'),
		client: 'post',
		props: { name: 'code', inputText: 'ciao' },
		start: host => host.querySelector('button[aria-label]').click(),
	},
])('$name failed request', (testCase) => {
	it('shows the message the api sent back', async () => {
		const { run } = await trigger(testCase);
		fetch.mockResolvedValueOnce(new Response(JSON.stringify({ message: 'Sezione non trovata' }), { status: 403 }));

		await run();

		expect(toastError).toHaveBeenCalledWith('Sezione non trovata');
		expect(toastError).toHaveBeenCalledOnce();
	});

	it('shows the transport error instead of breaking inside the catch', async () => {
		const { run } = await trigger(testCase);
		fetch.mockRejectedValueOnce(new Error('Network Error'));

		await run();

		expect(toastError).toHaveBeenCalledWith('Something went wrong');
		expect(toastError).toHaveBeenCalledOnce();
	});
});

describe('dead collection mixin', () => {
	it('leaves no reference to its members in the admin components', () => {
		const sources = [
			'resources/js/components/admin/SideBar.vue',
			'resources/js/components/admin/SideBarItems.vue',
			'resources/js/components/admin/GeneratorInputComponent.vue',
		].map(path => readFileSync(path, 'utf8'));

		sources.forEach(source => {
			expect(source).not.toContain('showMessage');
			expect(source).not.toContain('ERROR_CLASS');
		});
	});
});
