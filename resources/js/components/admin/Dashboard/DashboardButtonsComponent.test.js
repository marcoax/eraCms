import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import { createI18n } from 'vue-i18n';
import DashboardButtonsComponent from './DashboardButtonsComponent.vue';
import { notifyError } from '../../composable/useNotifier';
import en from '../../../admin/lang/en.json';


vi.mock('../../composable/useNotifier', () => ({ notifyError: vi.fn() }));

const item = (title, section, extra = {}) => ({ title, section, url: `/admin/list/${title}`, iconClass: 'fas fa-file', pills: 3, footer_url: '', total: null, ...extra });
const items = [
	item('Website', 'See website', { url: '/', pills: null, footer_url: '/', footer_icon: 'fas fa-external-link-alt', target: '_new' }),
	item('Pages', 'cms', { sectionTitle: 'Cms', footer_url: '/admin/create/pages' }),
	item('News', 'cms', { sectionTitle: 'Cms' }),
	item('Media', 'media', { sectionTitle: 'Media' }),
	item('Orders', 'shop', { sectionTitle: 'Shop', pills: 7, total: '€ 120,00' }),
];

let app;
const mount = async (response = { data: items }) => {
	vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify(response))));
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(DashboardButtonsComponent);
	app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
	app.mount(host);
	await new Promise(resolve => setTimeout(resolve, 0));
	await nextTick();
	return host;
};
const titles = host => [...host.querySelectorAll('h3')].map(node => node.textContent.trim());
const chip = (host, label) => [...host.querySelectorAll('[role="group"] button')].find(node => node.textContent.trim() === label);
const search = async (host, text) => {
	const input = host.querySelector('input[type="search"]');
	input.value = text;
	input.dispatchEvent(new Event('input'));
	await nextTick();
};

afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
	vi.clearAllMocks();
	vi.unstubAllGlobals();
});

describe('admin dashboard', () => {
	it('ends loading and shows an error without rendering rejected cards', async () => {
		const host = await mount({ status: 'KO', msg: 'Dashboard unavailable', data: items });

		await vi.waitFor(() => expect(notifyError).toHaveBeenCalledWith('Dashboard unavailable'));
		expect(titles(host)).toEqual([]);
		expect(notifyError).toHaveBeenCalledOnce();
	});

	it('groups the cards by section with one chip per group, both showing the group label', async () => {
		const host = await mount();

		expect([...host.querySelectorAll('h2')].map(node => node.textContent.trim())).toEqual(['See website', 'Cms', 'Media', 'Shop']);
		expect([...host.querySelectorAll('[role="group"] button')].map(node => node.textContent.trim())).toEqual(['All', 'See website', 'Cms', 'Media', 'Shop']);
		expect(chip(host, 'All').getAttribute('aria-pressed')).toBe('true');
	});

	it('filters by chip and text together', async () => {
		const host = await mount();

		chip(host, 'Cms').click();
		await nextTick();
		expect(titles(host)).toEqual(['Pages', 'News']);
		expect(chip(host, 'Cms').getAttribute('aria-pressed')).toBe('true');

		await search(host, 'new');
		expect(titles(host)).toEqual(['News']);

		chip(host, 'All').click();
		await nextTick();
		expect(titles(host)).toEqual(['News']);
	});

	it('shows the empty state when nothing matches', async () => {
		const host = await mount();

		chip(host, 'Media').click();
		await search(host, 'pages');

		expect(host.querySelectorAll('h3')).toHaveLength(0);
		expect(host.textContent).toContain('No sections match');
	});

	it('links "+" to creation only where a create link exists', async () => {
		const host = await mount();

		const addLinks = [...host.querySelectorAll('a[title="Add new"]')];
		expect(addLinks.map(node => node.getAttribute('href'))).toEqual(['/admin/create/pages']);
		expect(host.textContent).toContain('7 · € 120,00');
	});
});
