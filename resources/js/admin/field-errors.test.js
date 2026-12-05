import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import AdminEditTabs from '../components/admin/AdminEditTabs.vue';
import LocaleTabs from '../components/admin/LocaleTabs.vue';
import { TabsList, TabsTrigger, TabsContent } from '../components/admin/ui/tabs';
import { showFieldErrors } from './field-errors';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    history.replaceState(null, '', '/');
    vi.restoreAllMocks();
    vi.useRealTimers();
});

/** Mounts like the admin page: the errors are shown right after the mount, before any tick. */
const seoField = '<div class="cssRow"><div><input name="seo_title" aria-describedby="seo_title-hint"></div></div>';

function render(errors, seoContent = seoField) {
    document.body.innerHTML = `<header></header><div id="app"><form id="edit-form" data-field-errors='${JSON.stringify(errors)}'>
        <admin-edit-tabs data-admin-edit>
            <tabs-list>
                <tabs-trigger value="content_tab">Content</tabs-trigger>
                <tabs-trigger value="seo_tab">SEO</tabs-trigger>
            </tabs-list>
            <tabs-content value="content_tab" force-mount>
                <div class="cssRow"><div><label>Title</label></div><div><input name="title"></div></div>
                <div class="cssRow"><div><select name="tags[]" multiple></select></div></div>
            </tabs-content>
            <tabs-content value="seo_tab" force-mount>${seoContent}</tabs-content>
        </admin-edit-tabs>
    </form></div>`;
    app = createApp({ components: { AdminEditTabs, LocaleTabs, TabsList, TabsTrigger, TabsContent } });
    app.mount('#app');
}

const field = (name) => document.querySelector(`[name="${name}"]`);
const panel = (value) => document.querySelector(`[role="tabpanel"][data-tab-value="${value}"]`);

it('writes each error under its field and marks the field invalid', async () => {
    render({ seo_title: ['The meta title is too long.'], 'tags.0': ['The tag is unknown.'], unknown: ['Not a field.'] });

    showFieldErrors(document.getElementById('edit-form'));

    expect(field('seo_title').getAttribute('aria-invalid')).toBe('true');
    expect(field('seo_title').getAttribute('aria-describedby')).toBe('seo_title-hint seo_title-error');
    expect(document.getElementById('seo_title-error').textContent).toBe('The meta title is too long.');
    expect(field('seo_title').closest('.cssRow > *').contains(document.getElementById('seo_title-error'))).toBe(true);
    expect(field('tags[]').getAttribute('aria-invalid')).toBe('true');
    expect(document.getElementById('tags.0-error').textContent).toBe('The tag is unknown.');
    expect(field('title').hasAttribute('aria-invalid')).toBe(false);
    expect(document.querySelectorAll('.cssRow p')).toHaveLength(2);
});

it('describes and focuses the control that script put in place of the posted field', async () => {
    render({ category_id: ['The category is required.'] }, `<div class="cssRow">
        <div><label id="field-category_id-label" for="field-category_id">Category</label></div>
        <div>
            <div data-slot="multiselect"><input id="field-category_id" role="combobox"></div>
            <input type="hidden" name="category_id">
        </div>
    </div>`);
    vi.spyOn(window, 'scrollTo').mockImplementation(() => {});

    showFieldErrors(document.getElementById('edit-form'));
    await vi.waitFor(() => expect(document.activeElement).toBe(document.getElementById('field-category_id')));

    const search = document.getElementById('field-category_id');
    expect(search.getAttribute('aria-invalid')).toBe('true');
    expect(search.getAttribute('aria-describedby')).toBe('category_id-error');
    expect(field('category_id').hasAttribute('aria-invalid')).toBe(false);
});

it('opens the tab holding the first error in the form and brings its message into view', async () => {
    vi.useFakeTimers();
    render({ seo_title: ['The meta title is too long.'] });
    const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => {});

    showFieldErrors(document.getElementById('edit-form'));
    await nextTick();
    vi.runAllTimers();

    expect(panel('seo_tab').dataset.state).toBe('active');
    expect(location.hash).toBe('#seo_tab');
    expect(scrollTo).toHaveBeenCalledOnce();
    expect(document.activeElement).toBe(field('seo_title'));
});

it('opens the edit tab, then the language holding the first error', async () => {
    vi.useFakeTimers();
    render({ seo_title_it: ['Too long.'] }, `<locale-tabs :locales="{ en: 'English', it: 'Italiano' }" label="Language">
        <tabs-content value="en" force-mount><div class="cssRow"><div><input name="seo_title"></div></div></tabs-content>
        <tabs-content value="it" force-mount><div class="cssRow"><div><input name="seo_title_it"></div></div></tabs-content>
    </locale-tabs>`);
    vi.spyOn(window, 'scrollTo').mockImplementation(() => {});

    showFieldErrors(document.getElementById('edit-form'));
    await nextTick();
    vi.runAllTimers();
    await nextTick();
    vi.runAllTimers();

    expect(panel('seo_tab').dataset.state).toBe('active');
    expect(panel('it').dataset.state).toBe('active');
    expect(document.activeElement).toBe(field('seo_title_it'));
});

it('keeps the current tab when the first error is already visible', async () => {
    render({ seo_title: ['Too long.'], title: ['Required.'] });
    const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => {});

    showFieldErrors(document.getElementById('edit-form'));

    expect(panel('content_tab').dataset.state).toBe('active');
    expect(scrollTo).toHaveBeenCalledOnce();
    expect(document.activeElement).toBe(field('title'));
});

it('leaves the form untouched without errors', async () => {
    render([]);
    const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => {});

    showFieldErrors(document.getElementById('edit-form'));

    expect(document.querySelector('[aria-invalid]')).toBeNull();
    expect(scrollTo).not.toHaveBeenCalled();
});
