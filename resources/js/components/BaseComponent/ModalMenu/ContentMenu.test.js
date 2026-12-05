import { afterEach, expect, it, vi } from 'vitest';
import { createApp, h, nextTick } from 'vue';
import { createPinia } from 'pinia';
import ContentMenu from './ContentMenu.vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore';

vi.mock('../../../admin/i18n/i18n', () => ({
    default: { global: { locale: { value: 'en' }, availableLocales: ['en', 'it'] } },
}));

let app;
/** Presses a tab the way a click does: reka selects on mousedown, the click must not submit the form. */
const press = (tab) => {
    tab.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    tab.click();
};
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

it('moves the active highlight to SEO and back without submitting the form', async () => {
    let store;
    document.body.innerHTML = '<form><div id="app"></div></form>';
    const submit = vi.fn((event) => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);
    app = createApp({
        setup() {
            store = useModalViewStore();
            store.state.modalConfig = { showSeo: true };
            return () => h(ContentMenu);
        },
    });
    app.use(createPinia());
    app.config.globalProperties.$t = (key) => key;
    app.mount('#app');
    const [content, seo] = document.querySelectorAll('[role="tab"]');

    press(seo);
    await nextTick();

    expect(store.state.tab).toBe('seo');
    expect(seo.getAttribute('aria-selected')).toBe('true');
    expect(seo.getAttribute('data-state')).toBe('active');
    expect(content.getAttribute('aria-selected')).toBe('false');
    expect(content.getAttribute('data-state')).toBe('inactive');

    press(content);
    await nextTick();

    expect(store.state.tab).toBe('content');
    expect(content.getAttribute('aria-selected')).toBe('true');
    expect(content.getAttribute('data-state')).toBe('active');
    expect(seo.getAttribute('aria-selected')).toBe('false');
    expect(seo.getAttribute('data-state')).toBe('inactive');
    expect(submit).not.toHaveBeenCalled();
});
