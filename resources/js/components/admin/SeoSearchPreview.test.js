import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import SeoSearchPreview from './SeoSearchPreview.vue';
import LocaleTabs from './LocaleTabs.vue';
import { TabsContent } from './ui/tabs';
import en from '../../admin/lang/en.json';
import itMessages from '../../admin/lang/it.json';
import { initMultiselectFields } from '../../admin/multiselect-fields';
import { cleanupAdminFields } from '../../admin/admin-fields';

let app;
afterEach(() => {
    cleanupAdminFields(document);
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});
const fields = ['seo_title', 'title', 'seo_name', 'name', 'seo_description', 'description', 'seo_no_index'];
const input = name => document.querySelector(`[name="${name}"]:not([type="hidden"])`);
const preview = () => document.querySelector('section');
const submitted = () => [...new FormData(document.querySelector('form')).entries()];

async function mount({ savedTitle = null, shared = false, customPermalink = false, language = 'en', relation = null, limits = { title: 62, description: 160 } } = {}) {
    const localeFields = suffix => Object.fromEntries(fields.map(field => [field, { name: shared && field === 'seo_no_index' ? field : field + suffix, value: null }]));
    const props = {
        siteName: 'Ceramics', limits, slugMarker: '__slug__',
        textFields: { title: ['seo_title', 'title'], name: ['seo_name', 'name'], description: ['seo_description', 'description'] },
        locales: { en: { url: 'https://shop.test/en/bowls', urlTemplate: 'https://shop.test/en/__slug__', homeUrl: 'https://shop.test/en', slug: { name: 'slug', value: 'bowls' }, fields: localeFields('') }, it: { url: 'https://shop.test/it/ciotole', urlTemplate: 'https://shop.test/it/__slug__', homeUrl: 'https://shop.test/it', slug: { name: 'slug_it', value: 'ciotole' }, fields: localeFields('_it') } },
    };
    props.locales.en.fields.seo_title.value = savedTitle;
    if (customPermalink) {
        props.locales.en.permalink = { name: 'permalink', value: 'catalog/bowls', urlTemplate: 'https://shop.test/en/__slug__' };
        props.locales.en.url = 'https://shop.test/en/catalog/bowls';
    }
    const controls = suffix => `<input name="slug${suffix}" value="${suffix ? 'ciotole' : 'bowls'}"><input name="seo_title${suffix}" value=""><input name="title${suffix}" value="Content ${suffix || 'en'}">
        <textarea name="seo_description${suffix}"></textarea><textarea name="description${suffix}" id="editor${suffix}">Content description ${suffix || 'en'}</textarea>
        <input type="hidden" name="seo_no_index${suffix}" value="0"><input type="checkbox" name="seo_no_index${suffix}" value="1">`;
    document.body.innerHTML = `<div id="app"><form>${customPermalink ? '<input name="permalink" value="catalog/bowls">' : ''}
        <locale-tabs :locales="{ en: 'English', it: 'Italiano' }" label="Language">
            <template v-slot="{ locale }">
                <seo-search-preview :preview="preview" :locale="locale"></seo-search-preview>
                <tabs-content value="en" force-mount>${controls('')}</tabs-content>
                <tabs-content value="it" force-mount>${controls('_it')}</tabs-content>
            </template>
        </locale-tabs>
    </form></div>`;
    if (relation) {
        const select = document.createElement('select');
        select.name = relation;
        const choices = document.createElement('span');
        choices.hidden = true;
        choices.dataset.seoPreviewField = relation;
        const slugs = {};
        for (const value of ['', 'bowls', 'plates', 'home']) {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value || 'None';
            if (value) slugs[value] = Object.fromEntries(['en', 'it'].map(locale => [locale, value === 'home' ? null : `${locale}-${value}`]));
            select.add(option);
        }
        choices.dataset.seoPreviewChoices = JSON.stringify({
            marker: '__relation__', slugs,
            templates: Object.fromEntries(['en', 'it'].map(locale => [locale, {
                urlTemplate: `https://shop.test/${locale}/__relation__/__slug__`,
                homeUrl: `https://shop.test/${locale}/__relation__/home`,
            }])),
            empty: Object.fromEntries(['en', 'it'].map(locale => [locale, {
                urlTemplate: `https://shop.test/${locale}/__slug__`, homeUrl: `https://shop.test/${locale}`,
            }])),
        });
        document.querySelector('form').append(select, choices);
    }
    app = createApp({ components: { SeoSearchPreview, LocaleTabs, TabsContent }, setup: () => ({ preview: props }) });
    app.use(createI18n({ legacy: false, locale: language, messages: { en, it: itMessages } }));
    app.mount('#app');
    await nextTick();
}
async function edit(name, value, event = 'input') {
    input(name).value = value;
    input(name).dispatchEvent(new Event(event, { bubbles: true }));
    await nextTick();
}
async function italian() {
    document.querySelector('[role="tab"][data-tab-value="it"]').dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
    await nextTick();
}

it('reads actual current form values and shows the configured site and locale breadcrumb', async () => {
    await mount();
    expect(preview().textContent).toContain('Ceramics');
    expect(preview().textContent).toContain('shop.test › en › bowls');
    expect(preview().textContent).toContain('Content en');
    expect(preview().textContent).toContain('Content description en');
    expect(preview().compareDocumentPosition(input('seo_title')) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
});

it('updates explicit SEO and content fallbacks without changing form values or treating whitespace as empty', async () => {
    await mount();
    await edit('title', 'Unsaved bowl');
    await edit('description', '<p>Hand<strong>made</strong> &amp; painted</p>');
    expect(preview().textContent).toContain('Unsaved bowl');
    expect(preview().textContent).toContain('Handmade & painted');
    await edit('seo_title', 'Chosen SEO');
    await edit('seo_description', 'Chosen description');
    await edit('title', 'Ignored fallback');
    expect(preview().textContent).toContain('Chosen SEO');
    expect(preview().textContent).not.toContain('Ignored fallback');
    await edit('seo_title', '');
    await edit('seo_description', '');
    expect(preview().textContent).toContain('Ignored fallback');
    expect(preview().textContent).toContain('Handmade & painted');
    await edit('seo_title', '   ');
    expect(preview().textContent).not.toContain('Ignored fallback');
    expect(input('seo_title').value).toBe('   ');
    expect(input('description').value).toBe('<p>Hand<strong>made</strong> &amp; painted</p>');
});

it('falls back from a null content title to name, while an explicitly empty title stays empty', async () => {
    await mount();
    input('title').remove();
    const name = document.createElement('input');
    name.name = 'name';
    name.value = 'Name fallback';
    document.querySelector('form').appendChild(name);
    name.dispatchEvent(new Event('input', { bubbles: true }));
    await nextTick();
    expect(preview().textContent).toContain('Name fallback');
    const title = document.createElement('input');
    title.name = 'title';
    document.querySelector('form').appendChild(title);
    title.dispatchEvent(new Event('input', { bubbles: true }));
    await nextTick();
    expect(preview().textContent).not.toContain('Name fallback');
});

it('follows the real locale selector and preserves every locale input on switches', async () => {
    await mount();
    await edit('seo_title', 'English SEO');
    await edit('seo_title_it', 'SEO italiano');
    const before = submitted();
    await italian();
    expect(preview().textContent).toContain('SEO italiano');
    expect(preview().textContent).toContain('shop.test › it › ciotole');
    expect(preview().textContent).not.toContain('English SEO');
    document.querySelector('[role="tab"][data-tab-value="en"]').dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
    await nextTick();
    expect(preview().textContent).toContain('English SEO');
    expect(submitted()).toEqual(before);
});

it('uses server URL patterns for unsaved slugs and their home-page rule without changing the form', async () => {
    await mount();
    await edit('slug', 'new-bowls');
    expect(preview().textContent).toContain('shop.test › en › new-bowls');
    await edit('slug', 'home');
    expect(preview().textContent).toContain('shop.test › en');
    expect(preview().textContent).not.toContain('› home');
    await italian();
    await edit('slug_it', 'nuove-ciotole');
    expect(preview().textContent).toContain('shop.test › it › nuove-ciotole');
    expect(input('slug').value).toBe('home');
    expect(input('slug_it').value).toBe('nuove-ciotole');
});

it('keeps an explicit permalink over slug edits and uses the route pattern when it is cleared', async () => {
    await mount({ customPermalink: true });
    expect(preview().textContent).toContain('shop.test › en › catalog › bowls');
    await edit('slug', 'plates');
    expect(preview().textContent).toContain('shop.test › en › catalog › bowls');
    await edit('permalink', 'new/plates');
    expect(preview().textContent).toContain('shop.test › en › new › plates');
    await edit('permalink', '');
    expect(preview().textContent).toContain('shop.test › en › plates');
    expect(input('slug').value).toBe('plates');
    expect(input('permalink').value).toBe('');
});

it.each([
    { relation: 'category_id', enhanced: false }, { relation: 'parent_id', enhanced: false },
    { relation: 'category_id', enhanced: true }, { relation: 'parent_id', enhanced: true },
])('follows unsaved $relation choices in both locales, enhanced=$enhanced, while custom permalinks still win', async ({ relation, enhanced }) => {
    await mount({ customPermalink: true, relation });
    const select = document.querySelector(`[name="${relation}"]`);
    document.querySelector('[data-seo-preview-field]').dataset.seoPreviewChoices = 'not JSON: cached on mount';
    if (enhanced) {
        select.classList.add('selectize');
        initMultiselectFields(document.querySelector('form'));
    }
    const choose = async value => {
        if (enhanced && value === '') {
            document.querySelector('[data-clear]').dispatchEvent(new MouseEvent('click', { bubbles: true }));
        } else if (enhanced) {
            document.querySelector('[data-slot="multiselect"] input').dispatchEvent(new MouseEvent('click', { bubbles: true }));
            await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-option"]')).not.toBeNull());
            const option = [...document.querySelectorAll('[data-slot="multiselect-option"]')].find(element => element.textContent.trim() === (value || 'None'));
            option.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        } else {
            select.value = value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        await nextTick();
        await nextTick();
    };
    await choose('plates');
    expect(preview().textContent).toContain('shop.test › en › catalog › bowls');
    await edit('permalink', '');
    expect(preview().textContent).toContain('shop.test › en › en-plates › bowls');
    await choose('bowls');
    expect(preview().textContent).toContain('shop.test › en › en-bowls › bowls');
    await italian();
    expect(preview().textContent).toContain('shop.test › it › it-bowls › ciotole');
    await choose('plates');
    expect(preview().textContent).toContain('shop.test › it › it-plates › ciotole');
    expect(input('slug').value).toBe('bowls');
    expect(input('slug_it').value).toBe('ciotole');
    expect(document.querySelector(`[name="${relation}"]`).value).toBe('plates');
    await choose('home');
    expect(preview().textContent).toContain('shop.test › it › ciotole');
    await choose('');
    expect(preview().textContent).toContain('shop.test › it › ciotole');
});

it('truncates only displayed text using configured lengths, including Unicode characters', async () => {
    await mount({ limits: { title: 4, description: 8 } });
    await edit('seo_title', '😀😀😀😀😀');
    await edit('seo_description', 'Long description unchanged');
    expect(preview().textContent).toContain('😀😀😀😀…');
    expect(preview().textContent).toContain('Long des…');
    expect(input('seo_title').value).toBe('😀😀😀😀😀');
    expect(input('seo_description').value).toBe('Long description unchanged');
});

it.each([false, true])('dims and restores the preview for locale or shared noindex, shared=%s', async shared => {
    await mount({ shared });
    await italian();
    const checkbox = input(shared ? 'seo_no_index' : 'seo_no_index_it');
    const before = submitted();
    checkbox.checked = true;
    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
    await nextTick();
    expect(preview().querySelector('[role="status"]').textContent).toContain('does not indicate actual indexing');
    expect(preview().querySelector('.opacity-60')).not.toBeNull();
    checkbox.checked = false;
    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
    await nextTick();
    expect(preview().querySelector('[role="status"]')).toBeNull();
    expect(preview().querySelector('.opacity-60')).toBeNull();
    expect(submitted()).toEqual(before);
});

it('reads live TinyMCE content on editor events without writing to its underlying textarea', async () => {
    await mount();
    const before = submitted();
    const save = vi.fn();
    vi.stubGlobal('tinymce', { get: id => ({ getContent: () => id === 'editor' ? '<p>Live <strong>editor</strong></p>' : '<p>Editor italiano</p>' }), triggerSave: save });
    input('description').dispatchEvent(new Event('admin-editor-input', { bubbles: true }));
    await nextTick();
    expect(preview().textContent).toContain('Live editor');
    await italian();
    expect(preview().textContent).toContain('Editor italiano');
    expect(preview().textContent).not.toContain('Live editor');
    expect(submitted()).toEqual(before);
    await edit('title_it', 'Titolo non salvato');
    expect(preview().textContent).toContain('Titolo non salvato');
    expect(input('title_it').value).toBe('Titolo non salvato');
    expect(save).not.toHaveBeenCalled();
});

it('renders translated labels and treats authored markup as text', async () => {
    await mount({ language: 'it' });
    await edit('seo_title', 'Safe <b>title</b><img src=x onerror="alert(1)">');
    expect(preview().textContent).toContain('Anteprima del risultato di ricerca');
    expect(preview().textContent).not.toContain('admin.seo.');
    expect(preview().querySelector('img')).toBeNull();
    expect(preview().textContent).toContain('Safe title');
    expect(input('seo_title').value).toContain('<img src=x');
});

it('separates the words of a title line break as the public title does', async () => {
    await mount();
    await edit('seo_title', 'Our<br>services<br/>today');
    expect(preview().textContent).toContain('Our services today');
});

it('uses saved fallback for hidden-only and absent controls but not a rendered empty control', async () => {
    await mount({ savedTitle: 'Saved SEO title' });
    expect(preview().textContent).toContain('Content en');
    const title = input('seo_title');
    title.type = 'hidden';
    title.value = 'Hidden value is not authored text';
    title.dispatchEvent(new Event('input', { bubbles: true }));
    await nextTick();
    expect(preview().textContent).toContain('Saved SEO title');
    expect(preview().textContent).not.toContain('Hidden value is not authored text');
    title.remove();
    await edit('title', 'Changed content fallback');
    expect(preview().textContent).toContain('Saved SEO title');
});

it('reads the ordinary textarea while TinyMCE has not initialized its editor', async () => {
    await mount();
    vi.stubGlobal('tinymce', { get: () => null });
    await edit('description', '<p>Ordinary pending editor</p>');
    expect(preview().textContent).toContain('Ordinary pending editor');
    expect(submitted()).toContainEqual(['description', '<p>Ordinary pending editor</p>']);
});
