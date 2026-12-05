import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import AdminMobileOnly from './AdminMobileOnly.vue';
import AdminSidebar from './AdminSidebar.vue';
import SideBarItems from './SideBarItems.vue';
import SideBarLink from './SideBarLink.vue';
import SideBarToggle from './SideBarToggle.vue';
import { SIDEBAR_COLLAPSED_KEY } from '../composable/useAdminSidebar';
import en from '../../admin/lang/en.json';

const shell = `
    <header><side-bar-toggle></side-bar-toggle></header>
    <admin-sidebar>
        <ul>
            <side-bar-link href="/" icon="fas fa-globe" label="View site"></side-bar-link>
            <side-bar-link href="/admin" icon="fas fa-th" label="Dashboard" active></side-bar-link>
            <side-bar-link href="#pages" icon="fas fa-newspaper" label="Pages"></side-bar-link>
        </ul>
    </admin-sidebar>`;

let app;

function useViewport(isDesktop) {
    vi.stubGlobal('matchMedia', (media) => ({
        matches: isDesktop,
        media,
        addEventListener() {},
        removeEventListener() {},
    }));
}

async function mount(template = shell, data = () => ({})) {
    document.body.innerHTML = `<div id="app">${template}</div>`;
    app = createApp({ components: { AdminMobileOnly, AdminSidebar, SideBarItems, SideBarLink, SideBarToggle }, data });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    await nextTick();
}

function unmount() {
    app?.unmount();
    app = null;
    document.body.innerHTML = '';
}

const toggle = () => document.querySelector('header button');
const sidebar = () => document.querySelector('#admin-sidebar');
const keydown = (target, key) => target.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true }));

beforeEach(() => localStorage.clear());

afterEach(() => {
    unmount();
    vi.unstubAllGlobals();
});

describe('desktop sidebar', () => {
    beforeEach(() => useViewport(true));

    it('collapses to icons with tooltip labels and stays collapsed on the next page', async () => {
        await mount();
        expect(sidebar().tagName).toBe('ASIDE');
        expect(toggle().getAttribute('aria-expanded')).toBe('true');
        expect(sidebar().querySelector('a span').classList.contains('sr-only')).toBe(false);

        toggle().click();
        await nextTick();

        expect(sidebar().hasAttribute('data-collapsed')).toBe(true);
        expect(sidebar().classList.contains('w-[68px]')).toBe(true);
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
        expect(toggle().getAttribute('aria-label')).toBe('Expand sidebar');
        expect(localStorage.getItem(SIDEBAR_COLLAPSED_KEY)).toBe('true');

        const pages = sidebar().querySelector('a[href="#pages"]');
        expect(pages.textContent.trim()).toBe('Pages');
        expect(pages.querySelector('span').classList.contains('sr-only')).toBe(true);
        pages.focus();
        await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Pages'));

        unmount();
        await mount();

        expect(sidebar().hasAttribute('data-collapsed')).toBe(true);
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
    });

    it('shows no tooltip while expanded', async () => {
        await mount();
        sidebar().querySelector('a[href="#pages"]').focus();
        await new Promise((resolve) => setTimeout(resolve, 50));

        expect(document.querySelector('[role="tooltip"]')).toBeNull();
    });
});

describe('mobile drawer', () => {
    beforeEach(() => useViewport(false));

    async function openDrawer() {
        toggle().focus();
        toggle().click();
        await vi.waitFor(() => expect(document.querySelector('[role="dialog"]')).not.toBeNull());
        return document.querySelector('[role="dialog"]');
    }

    const isClosed = () => expect(document.querySelector('[role="dialog"]')).toBeNull();

    it('opens from the hamburger, traps focus, and closes with Esc back on the hamburger', async () => {
        await mount();
        expect(sidebar()).toBeNull();
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
        expect(toggle().getAttribute('aria-label')).toBe('Menu');

        const drawer = await openDrawer();
        expect(drawer.id).toBe('admin-sidebar');
        expect(drawer.textContent).toContain('Menu');
        expect(toggle().getAttribute('aria-expanded')).toBe('true');
        expect(document.body.style.overflow).toBe('hidden');
        // In the drawer labels are always shown: the desktop collapse does not apply.
        expect(drawer.querySelector('a span').classList.contains('sr-only')).toBe(false);

        const links = [...drawer.querySelectorAll('a')];
        await vi.waitFor(() => expect(drawer.contains(document.activeElement)).toBe(true));
        links.at(-1).focus();
        keydown(links.at(-1), 'Tab');
        expect(document.activeElement).toBe(links[0]);

        keydown(document.activeElement, 'Escape');
        await vi.waitFor(isClosed);
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
        expect(document.activeElement).toBe(toggle());
    });

    it('closes when a link is followed', async () => {
        await mount();
        const drawer = await openDrawer();

        const link = drawer.querySelector('a[href="#pages"]');
        link.addEventListener('click', (event) => event.preventDefault());
        link.click();

        await vi.waitFor(isClosed);
    });

    it('closes on a backdrop tap', async () => {
        await mount();
        await openDrawer();

        document.querySelector('[data-slot="sheet-overlay"]').dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));

        await vi.waitFor(isClosed);
    });
});

describe('menu group', () => {
    beforeEach(() => useViewport(true));

    const link = (section, title) => ({ section, title, url: `/admin/list/${section}`, iconClass: 'fas fa-file', target: null });
    const pages = { ...link('articles', 'Pages'), sectionTitle: 'Cms', submenu: [link('news', 'News'), link('faqs', 'Faqs')] };

    async function mountGroup(currentSection, item = pages) {
        await mount('<ul><side-bar-items :item="item" :current-section="current"></side-bar-items></ul>', () => ({ item, current: currentSection }));
        return document.querySelector('button');
    }

    it('starts open on a section it holds and marks that entry as the current page', async () => {
        const groupToggle = await mountGroup('news');

        expect(groupToggle.textContent.trim()).toBe('Cms');
        expect(groupToggle.getAttribute('aria-expanded')).toBe('true');
        expect([...document.querySelectorAll('a')].map((a) => a.textContent.trim())).toEqual(['Pages', 'News', 'Faqs']);
        expect(document.querySelector('[aria-current="page"]').getAttribute('href')).toBe('/admin/list/news');
    });

    it('shows the group label and the current link for a single grouped section', async () => {
        const toggle = await mountGroup('api_docs', { ...link('api_docs', 'API Docs'), sectionTitle: 'Administration', submenu: [] });

        expect(toggle.textContent.trim()).toBe('Administration');
        expect(toggle.getAttribute('aria-expanded')).toBe('true');
        expect(document.querySelector('a[aria-current="page"]').textContent.trim()).toBe('API Docs');
    });

    it('renders a standalone section as a direct link', async () => {
        const toggle = await mountGroup('api_docs', { ...link('api_docs', 'API Docs'), sectionTitle: '', submenu: [] });

        expect(toggle).toBeNull();
        expect(document.querySelector('a').getAttribute('href')).toBe('/admin/list/api_docs');
    });

    it('starts closed elsewhere and opens on click', async () => {
        const groupToggle = await mountGroup('orders');
        expect(groupToggle.getAttribute('aria-expanded')).toBe('false');
        expect(document.querySelector('a')).toBeNull();

        groupToggle.click();
        await nextTick();

        expect(groupToggle.getAttribute('aria-expanded')).toBe('true');
        expect(document.querySelectorAll('a')).toHaveLength(3);
    });

    it.each([
        ['newsletters', link('contacts', 'Info Request'), [link('newsletters', 'Newsletter')]],
        ['contacts', link('contacts', 'Info Request'), []],
    ])('keeps a startClosed group closed on %s until toggled and highlights the current list', async (section, firstLink, submenu) => {
        const toggle = await mountGroup(section, { ...firstLink, sectionTitle: 'Communications', startClosed: true, submenu });

        expect(toggle.textContent.trim()).toBe('Communications');
        expect(toggle.getAttribute('aria-expanded')).toBe('false');
        expect(document.querySelector('a')).toBeNull();

        toggle.click();
        await nextTick();

        expect(toggle.getAttribute('aria-expanded')).toBe('true');
        expect([...document.querySelectorAll('a')].map((anchor) => anchor.textContent.trim())).toEqual([firstLink, ...submenu].map((entry) => entry.title));
        expect(document.querySelector('a[aria-current="page"]').getAttribute('href')).toBe(`/admin/list/${section}`);

        toggle.click();
        await nextTick();

        expect(toggle.getAttribute('aria-expanded')).toBe('false');
        expect(document.querySelector('a')).toBeNull();
    });
});

describe('mobile-only content', () => {
    const template = '<admin-mobile-only><a href="/tools">Tools</a></admin-mobile-only>';

    it('is rendered below the desktop breakpoint', async () => {
        useViewport(false);
        await mount(template);
        expect(document.querySelector('a[href="/tools"]')).not.toBeNull();
    });

    it('is left out of the desktop DOM, so keyboard navigation never reaches it', async () => {
        useViewport(true);
        await mount(template);
        expect(document.querySelector('a[href="/tools"]')).toBeNull();
    });
});
