import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import PlaceholderContentButton from './PlaceholderContentButton.vue';
import SeoSearchPreview from './SeoSearchPreview.vue';
import SeoSuggestionPanel from './SeoSuggestionPanel.vue';
import en from '../../admin/lang/en.json';
import i18n from '../../admin/i18n/i18n';
import { initEditPage } from '../../admin/cms';

let app;
let protection;
let controller;
const request = vi.fn();
const answer = data => Response.json({ status: 'OK', data });
const field = name => document.querySelector(`#edit-form [name="${name}"]`);
const button = text => [...document.querySelectorAll('button')].find(element => element.textContent.trim() === text);
const filled = () => document.querySelector('#edit-form [role="status"]').textContent;
const submitted = () => Object.fromEntries(new FormData(document.querySelector('#edit-form')));
const blocked = () => {
    const event = new Event('beforeunload', { cancelable: true });
    window.dispatchEvent(event);
    return event.defaultPrevented;
};

beforeEach(() => {
    request.mockReset();
    vi.stubGlobal('fetch', request);
    window._ADMIN_SERVER_PATH = '/admin';
    i18n.global.locale.value = 'en';
    controller = new AbortController();
});
afterEach(() => {
    protection?.stop();
    protection = undefined;
    controller.abort();
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    delete window._ADMIN_SERVER_PATH;
});

async function mount({ editor = false, consumers = false, initial = '' } = {}) {
    const names = ['title', 'description', 'title_it', 'missing'];
    const preview = {
        siteName: 'Ceramics', limits: { title: 62, description: 160 }, slugMarker: '__slug__',
        textFields: { title: ['seo_title', 'title'], name: ['seo_name', 'name'], description: ['seo_description', 'description'] },
        locales: { en: { url: 'https://shop.test/bowls', urlTemplate: 'https://shop.test/__slug__', homeUrl: 'https://shop.test', slug: { name: 'slug', value: 'bowls' }, fields: Object.fromEntries(['title', 'description', 'seo_title', 'seo_description'].map(name => [name, { name, value: null }])) } },
    };
    const panel = {
        section: 'news', recordId: '7', fields: { en: { sources: { title: 'title', description: 'description' }, seoTitle: 'seo_title', seoDescription: 'seo_description' } },
        titleMaxLength: 65, descriptionMaxLength: 160, maxAvoidedOptions: 4, placeholderLocales: [],
        guidelines: { markdown: '', defaultTone: 'professional', unfilled: false, canEdit: false, maxBytes: 20000, tones: { professional: 'admin.seo_suggestion.tones.professional' } },
    };
    document.body.innerHTML = `<form id="other"><input name="title" value="Other form"><textarea id="other-editor" name="description">Other description</textarea></form>
        <div id="app"><form id="edit-form" data-admin-edit>
        <input name="title"><textarea id="content-editor" name="description" class="${editor ? 'wysiwyg' : ''}"></textarea><input name="title_it"><input name="seo_title"><textarea name="seo_description"></textarea>
        <placeholder-content-button :form="form"></placeholder-content-button>
        ${consumers ? '<seo-search-preview :preview="preview" locale="en"></seo-search-preview><seo-suggestion-panel :panel="panel" locale="en"></seo-suggestion-panel>' : ''}
        </form></div>`;
    app = createApp({ components: { PlaceholderContentButton, SeoSearchPreview, SeoSuggestionPanel }, setup: () => ({ form: { section: 'news', fields: names, sizes: ['small'], defaultSize: 'small' }, preview, panel }) });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    field('description').value = initial;
    await nextTick();
}

/** Substitute only TinyMCE; notifications traverse the actual cms.js SetContent bridge. */
async function initializeEditor(content) {
    const textarea = field('description');
    const handlers = {};
    const editor = {
        content, getElement: () => textarea, getDoc: () => null,
        on: (events, handler) => events.split(' ').forEach(event => { handlers[event] = handler; }),
        getContent: () => editor.content,
        setContent: value => { editor.content = value; handlers.SetContent(); },
        save: () => { textarea.value = editor.content; },
    };
    vi.stubGlobal('tinymce', {
        init: settings => { settings.setup(editor); return Promise.resolve(); },
        get: id => id === textarea.id ? editor : null,
        triggerSave: () => editor.save(),
    });
    protection = await initEditPage(controller.signal);
    return editor;
}

async function fill() {
    button('Fill with dummy content').click();
    await nextTick();
    await vi.waitFor(() => expect(button('Fill with dummy content').disabled).toBe(false));
    await nextTick();
}

it.each(['absent', 'uninitialized'])('fills ordinary and translated fields locally with TinyMCE %s and leaves submit-ready values', async mode => {
    await mount();
    if (mode === 'uninitialized') vi.stubGlobal('tinymce', { get: () => null });
    field('description').value = 'Keep authored content';
    request.mockResolvedValue(answer({ values: { title: 'Generated title', description: 'Do not replace', title_it: 'Titolo generato', missing: 'No control' } }));
    protection = await initEditPage(controller.signal);

    await fill();

    expect(JSON.parse(request.mock.calls[0][1].body)).toEqual({ section: 'news', size: 'small', values: { title: '', description: 'Keep authored content', title_it: '', missing: '' } });
    expect(submitted()).toMatchObject({ title: 'Generated title', description: 'Keep authored content', title_it: 'Titolo generato' });
    expect(new FormData(document.querySelector('#other')).get('title')).toBe('Other form');
    expect(filled()).toBe(i18n.global.t('admin.placeholder_content.filled', { count: 2 }));
    expect(blocked()).toBe(true);
});

it.each(['<p><br></p>', '<p> &nbsp; &#160; </p>', '   '])('fills a live editor containing only empty markup/entities/whitespace: %s', async initial => {
    await mount({ editor: true, consumers: true });
    const editor = await initializeEditor(initial);
    request.mockResolvedValue(answer({ values: { description: '<p>Generated <strong>body</strong></p>' } }));
    expect(blocked()).toBe(false);

    await fill();

    expect(editor.getContent()).toBe('<p>Generated <strong>body</strong></p>');
    expect(submitted().description).toBe(editor.getContent());
    expect(document.querySelector('#edit-form section').textContent).toContain('Generated body');
    expect(blocked()).toBe(true);
    expect(filled()).toBe(i18n.global.t('admin.placeholder_content.filled', { count: 1 }));
});

it.each([false, true])('preserves text entered during a pending request, editor=%s', async richText => {
    await mount({ editor: richText });
    const editor = richText ? await initializeEditor('') : null;
    let resolve;
    request.mockReturnValue(new Promise(done => { resolve = done; }));
    button('Fill with dummy content').click();
    button('Fill with dummy content').click();
    await nextTick();
    expect(button('Fill with dummy content').disabled).toBe(true);
    if (editor) editor.content = '<p>Written while waiting</p>';
    else field('description').value = 'Written while waiting';

    resolve(answer({ values: { description: 'Late generated content', title: 'Still empty' } }));
    await vi.waitFor(() => expect(button('Fill with dummy content').disabled).toBe(false));

    expect(editor?.getContent() ?? field('description').value).toContain('Written while waiting');
    expect(field('title').value).toBe('Still empty');
    expect(filled()).toBe(i18n.global.t('admin.placeholder_content.filled', { count: 1 }));
    expect(request).toHaveBeenCalledOnce();
});

it('reports a failed response without writing any fields', async () => {
    await mount();
    request.mockResolvedValue(Response.json({ status: 'KO', msg: 'Generation failed' }, { status: 422 }));
    const before = submitted();

    await fill();

    expect(submitted()).toEqual(before);
    expect(filled()).toContain('Generation failed');
});

it('invalidates shown SEO options after a programmatic editor fill and sends live source text on regeneration', async () => {
    await mount({ editor: true, consumers: true });
    const editor = await initializeEditor('');
    const options = [1, 2, 3].map(number => ({ title: `SEO ${number}`, description: `Description ${number}` }));
    request.mockImplementation(async url => answer(url.includes('seo-next-to-fix') ? { complete: 0, total: 1, nextUrl: null }
        : url.includes('placeholder-content') ? { values: { description: '<p>Generated source</p>' } }
            : { verdict: 'ok', reason: '', options }));
    button('SEO suggestions').click();
    await vi.waitFor(() => expect(button('Generate')).toBeTruthy());
    button('Generate').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"] section button')?.disabled).toBe(false));

    await fill();

    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"] section button').disabled).toBe(true));
    editor.content = '<p>Latest unsaved source</p>';
    button('Regenerate').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"] section button').disabled).toBe(false));
    const last = request.mock.calls.filter(([url]) => url.endsWith('/seo-suggestion')).at(-1);
    expect(JSON.parse(last[1].body).sources.description).toBe('<p>Latest unsaved source</p>');
    protection.markSaved();
    expect(blocked()).toBe(false);
    document.querySelector('[data-slot="sheet-content"] section button').click();
    await nextTick();
    expect(submitted()).toMatchObject({ seo_title: 'SEO 1', seo_description: 'Description 1' });
    expect(document.querySelector('#edit-form section').textContent).toContain('SEO 1');
    expect(document.querySelector('#edit-form section').textContent).toContain('Description 1');
    expect(blocked()).toBe(true);
});

it('keeps prefilled live editor content and reports nothing to fill', async () => {
    await mount({ editor: true });
    const editor = await initializeEditor('<p>Authored live content</p>');
    request.mockResolvedValue(answer({ values: { description: 'Generated replacement', missing: 'Absent' } }));

    await fill();

    expect(editor.getContent()).toBe('<p>Authored live content</p>');
    expect(submitted().description).toBe('<p>Authored live content</p>');
    expect(filled()).toBe(i18n.global.t('admin.placeholder_content.nothing_to_fill'));
    expect(blocked()).toBe(false);
});
