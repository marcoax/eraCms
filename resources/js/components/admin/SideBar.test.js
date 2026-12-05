import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp } from 'vue';
import { createI18n } from 'vue-i18n';
import { notifyError } from '../composable/useNotifier';
import en from '../../admin/lang/en.json';

vi.mock('../composable/useNotifier', () => ({ apiNotifier: vi.fn(), notifyError: vi.fn() }));

const link = (title, section) => ({ title, url: `/admin/list/${section}`, iconClass: 'fas fa-file', target: null, section, sectionTitle: '', submenu: [] });

let apps = [];

/** The items cache lives at module level: each test imports a fresh SideBar. */
async function mountSideBar(waitForItems = true) {
	const { default: SideBar } = await import('./SideBar.vue');
	const host = document.createElement('ul');
	document.body.append(host);
	const app = createApp(SideBar);
	app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
	app.mount(host);
	apps.push(app);
	if (waitForItems) await vi.waitFor(() => expect(host.querySelector('a')).not.toBeNull());
	return host;
}

const labels = host => [...host.querySelectorAll('a')].map(anchor => anchor.textContent.trim());
const activeLabel = host => host.querySelector('a[aria-current="page"]')?.textContent.trim();

beforeEach(() => {
	vi.resetModules();
	vi.clearAllMocks();
	window._ADMIN_SERVER_PATH = '/admin';
	vi.stubGlobal('_LOCALE', 'en');
	vi.stubGlobal('fetch', vi.fn().mockImplementation(async () => new Response(JSON.stringify({ data: [link('Pages', 'pages'), link('News', 'news')] }))));
});
afterEach(() => {
	apps.forEach(app => app.unmount());
	apps = [];
	document.body.innerHTML = '';
	delete window._ADMIN_SERVER_PATH;
	window.history.replaceState(null, '', '/');
	vi.unstubAllGlobals();
});

it('fetches the menu once per page and reuses it for every later instance', async () => {
	const first = await mountSideBar();
	const second = await mountSideBar();

	expect(fetch).toHaveBeenCalledTimes(1);
	expect(fetch).toHaveBeenCalledWith('/admin/api/nav-bar', expect.objectContaining({ method: 'GET', headers: expect.objectContaining({ 'X-Requested-With': 'XMLHttpRequest' }) }));
	expect(labels(first)).toEqual(['Pages', 'News']);
	expect(labels(second)).toEqual(['Pages', 'News']);
});

it('marks the section from the list URL as active', async () => {
	window.history.replaceState(null, '', '/admin/list/news');

	expect(activeLabel(await mountSideBar())).toBe('News');
});

it('skips the record id when reading the section from an edit URL', async () => {
	window.history.replaceState(null, '', '/admin/edit/pages/12');

	expect(activeLabel(await mountSideBar())).toBe('Pages');
});

it('does not cache a rejected menu and recovers when the drawer mounts again', async () => {
	fetch.mockResolvedValueOnce(new Response(JSON.stringify({ status: 'KO', msg: 'Menu unavailable', data: [link('Forbidden', 'forbidden')] })));

	const failed = await mountSideBar(false);
	await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Menu unavailable'));

	expect(labels(failed)).toEqual([]);
	expect(notifyError).toHaveBeenCalledOnce();
	expect(labels(await mountSideBar())).toEqual(['Pages', 'News']);
});
