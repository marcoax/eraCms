import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import LocaleTabs from './LocaleTabs.vue';
import SeoSuggestionPanel from './SeoSuggestionPanel.vue';
import SeoInputComponent from '../BaseComponent/SeoInputComponent.vue';
import SeoTextComponent from '../BaseComponent/SeoTextComponent.vue';
import { TabsContent } from './ui/tabs';
import en from '../../admin/lang/en.json';
import { initEditPage } from '../../admin/cms';

const panel = (placeholderLocales = [], canEdit = true) => JSON.stringify({
    section: 'news',
    recordId: '7',
    fields: {
        en: { sources: { title: 'title', description: 'description' }, seoTitle: 'seo_title', seoDescription: 'seo_description' },
        it: { sources: { title: 'title_it', description: 'description_it' }, seoTitle: 'seo_title_it', seoDescription: 'seo_description_it' },
    },
    titleMaxLength: 65,
    descriptionMaxLength: 160,
    maxAvoidedOptions: 4,
    placeholderLocales,
    guidelines: {
        markdown: '# Site guidelines', defaultTone: 'professional', unfilled: true, canEdit, maxBytes: 20000,
        tones: { professional: 'admin.seo_suggestion.tones.professional', friendly: 'admin.seo_suggestion.tones.friendly', technical: 'admin.seo_suggestion.tones.technical' },
    },
}).replaceAll('"', '&quot;');

/** The edit page as Blade renders it: the content fields, then the SEO half with the panel in the card header. */
const page = (placeholderLocales, canEdit = true) => `<div id="app"><form id="edit-form" data-admin-edit>
    <input name="title" value="Handmade bowls"><textarea name="description">Thrown on the wheel</textarea>
    <input name="title_it" value="Ciotole fatte a mano"><textarea name="description_it">Al tornio</textarea>
    <locale-tabs :locales="{&quot;en&quot;:&quot;English&quot;,&quot;it&quot;:&quot;Italiano&quot;}" label="Language" heading="Search engines"
        :seo-statuses="{ en: { label: 'English', status: 'complete', title: 'seo_title', description: 'seo_description', noIndex: 'seo_no_index' }, it: { label: 'Italiano', status: 'complete', title: 'seo_title_it', description: 'seo_description_it', noIndex: 'seo_no_index_it' } }">
        <template v-slot:actions="{ locale }"><seo-suggestion-panel :locale="locale" :panel="${panel(placeholderLocales, canEdit)}"></seo-suggestion-panel></template>
        <template v-slot="{ locale }">
            <tabs-content value="en" force-mount><seo-input-component name="seo_title" model-value="Old title"></seo-input-component><seo-text-component name="seo_description" model-value="Old description"></seo-text-component></tabs-content>
            <tabs-content value="it" force-mount><seo-input-component name="seo_title_it" model-value="Vecchio titolo"></seo-input-component><seo-text-component name="seo_description_it" model-value="Vecchia descrizione"></seo-text-component></tabs-content>
        </template>
    </locale-tabs>
</form></div>`;

const options = (prefix) => [1, 2, 3].map(number => ({ title: `${prefix} title ${number}`, description: `${prefix} description ${number}` }));
const answer = (data) => new Response(JSON.stringify({ status: 'OK', data }));

let app;
let formProtection;
const requestFetch = vi.fn();
const progressFetch = vi.fn();

async function mount(placeholderLocales = [], canEdit = true) {
    document.body.innerHTML = page(placeholderLocales, canEdit);
    app = createApp({ components: { LocaleTabs, SeoSuggestionPanel, SeoInputComponent, SeoTextComponent, TabsContent } });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    await nextTick();
}

const field = name => document.querySelector(`[name="${name}"]`);
const buttonNamed = label => Array.from(document.querySelectorAll('button')).find(button => button.textContent.trim() === label);
const optionCards = () => Array.from(document.querySelectorAll('[data-slot="sheet-content"] section'));
const sentBody = (call = 0) => JSON.parse(requestFetch.mock.calls[call][1].body);

async function selectLocale(locale) {
    document.querySelector(`[role="tab"][data-tab-value="${locale}"]`).dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
}

async function openPanel() {
    buttonNamed('SEO suggestions').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).not.toBeNull());
}

async function generate(label = 'Generate') {
    buttonNamed(label).click();
    await vi.waitFor(() => expect(buttonNamed(label === 'Generate' ? 'Regenerate' : label) ?? buttonNamed('Generate')).toBeTruthy());
    await vi.waitFor(() => expect(buttonNamed('Generating…')).toBeUndefined());
}

function edit(name, value) {
    field(name).value = value;
    field(name).dispatchEvent(new Event('input', { bubbles: true }));
}

beforeEach(() => {
    requestFetch.mockReset();
    progressFetch.mockReset().mockImplementation(async () => answer({ complete: 2, total: 5, nextUrl: '/admin/edit/news/8?seo_locale=en#seo_tab' }));
    vi.stubGlobal('fetch', vi.fn((url, ...args) => url.includes('/seo-next-to-fix') ? progressFetch(url, ...args) : requestFetch(url, ...args)));
    window._ADMIN_SERVER_PATH = '/admin';
});
afterEach(() => {
    formProtection?.stop();
    formProtection = undefined;
    app?.unmount();
    vi.unstubAllGlobals();
    document.body.innerHTML = '';
    delete window._ADMIN_SERVER_PATH;
    window.history.replaceState(null, '', '/');
});

it('generates for the selected locale from the unsaved sources and applies an option to that locale only', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('It') }));
    await mount();
    await selectLocale('it');
    edit('title_it', 'Ciotole <b>nuove</b>');
    await openPanel();

    expect(document.querySelector('[data-slot="sheet-content"] dl').textContent).toContain('Vecchio titolo');
    edit('seo_title_it', '');
    edit('seo_description_it', '');
    await nextTick();
    expect(document.querySelector('[role="tab"][data-tab-value="it"] .seo-status').textContent).toBe('Missing');
    await generate();

    expect(requestFetch).toHaveBeenCalledWith('/admin/api/services/seo-suggestion', expect.objectContaining({ method: 'POST' }));
    expect(sentBody()).toEqual({ section: 'news', locale: 'it', tone: 'professional', sources: { title: 'Ciotole <b>nuove</b>', description: 'Al tornio' }, avoid: [] });
    expect(optionCards()).toHaveLength(3);
    expect(optionCards()[0].querySelector('.seo-counter').textContent).toBe('10 / 65');

    const card = optionCards()[1];
    card.querySelector('input').value = 'Retouched';
    card.querySelector('input').dispatchEvent(new Event('input'));
    await nextTick();
    card.querySelector('button').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).toBeNull());

    expect([field('seo_title_it').value, field('seo_description_it').value]).toEqual(['Retouched', 'It description 2']);
    expect([field('seo_title').value, field('seo_description').value]).toEqual(['Old title', 'Old description']);
    expect(document.querySelector('[name="seo_title_it"]').closest('.col-auto').querySelector('.seo-counter').textContent).toBe('9 / 65');
    expect(document.querySelector('[role="tab"][data-tab-value="it"] .seo-status').textContent).toBe('Complete');
    expect(requestFetch).toHaveBeenCalledOnce();
});

it('sends the options already shown as the ones to avoid on Regenerate', async () => {
    requestFetch.mockResolvedValueOnce(answer({ verdict: 'ok', reason: '', options: options('First') }))
        .mockResolvedValueOnce(answer({ verdict: 'ok', reason: '', options: options('Second') }));
    await mount();
    await openPanel();
    await generate();

    buttonNamed('Regenerate').click();
    await vi.waitFor(() => expect(requestFetch).toHaveBeenCalledTimes(2));
    await vi.waitFor(() => expect(optionCards()[0].querySelector('input').value).toBe('Second title 1'));

    expect(sentBody(1).avoid).toEqual(options('First'));
});

it('keeps only the latest options to avoid, within the bound the server accepts', async () => {
    requestFetch.mockResolvedValueOnce(answer({ verdict: 'ok', reason: '', options: options('First') }))
        .mockResolvedValueOnce(answer({ verdict: 'ok', reason: '', options: options('Second') }))
        .mockResolvedValueOnce(answer({ verdict: 'ok', reason: '', options: options('Third') }));
    await mount();
    await openPanel();
    await generate();
    await generate('Regenerate');
    await generate('Regenerate');

    expect(sentBody(2).avoid).toEqual([...options('First'), ...options('Second')].slice(-4));
});

it('keeps the options obsolete when the locale changes and comes back', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    await generate();
    document.querySelector('[data-slot="sheet-content"] button[aria-label="Close"]').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).toBeNull());

    await selectLocale('it');
    await selectLocale('en');
    await openPanel();

    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain(en.admin.seo_suggestion.obsolete);
    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
});

it('makes the options not applicable once a source or the locale changes', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    await generate();
    edit('description', 'Changed after generation');
    document.querySelector('[data-slot="sheet-content"] section button').click();
    await nextTick();

    expect(field('seo_title').value).toBe('Old title');
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain(en.admin.seo_suggestion.obsolete);
    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
});

it.each(['input', 'change', 'admin-editor-input'])('keeps options obsolete after a source is changed and restored through %s until regeneration', async (event) => {
    requestFetch.mockImplementation(async () => answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    await generate();

    const source = field('description');
    const original = source.value;
    source.value = 'Changed after generation';
    source.dispatchEvent(new Event(event, { bubbles: true }));
    source.value = original;
    source.dispatchEvent(new Event(event, { bubbles: true }));
    await nextTick();

    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
    expect(field('seo_title').value).toBe('Old title');

    await generate('Regenerate');
    expect(optionCards().some(card => card.querySelector('button').disabled)).toBe(false);
    optionCards()[0].querySelector('button').click();
    expect(field('seo_title').value).toBe('En title 1');
});

it.each(['source', 'locale'])('keeps an answer obsolete when the %s changes and comes back during the request', async (changed) => {
    let respond;
    requestFetch.mockReturnValue(new Promise(resolve => { respond = resolve; }));
    await mount();
    await openPanel();
    buttonNamed('Generate').click();
    await nextTick();

    if (changed === 'source') {
        edit('title', 'Changed during the request');
        edit('title', 'Handmade bowls');
    } else {
        document.querySelector('[data-slot="sheet-content"] button[aria-label="Close"]').click();
        await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).toBeNull());
        await selectLocale('it');
        await selectLocale('en');
        await openPanel();
    }

    respond(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await vi.waitFor(() => expect(optionCards()).toHaveLength(3));

    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
    expect(field('seo_title').value).toBe('Old title');
});

it('keeps options applicable when only SEO fields or sources of another locale change', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    await generate();

    edit('title_it', 'Titolo modificato');
    edit('seo_title', 'Manual SEO title');
    await nextTick();

    expect(optionCards().some(card => card.querySelector('button').disabled)).toBe(false);
    optionCards()[0].querySelector('button').click();
    expect(field('seo_title').value).toBe('En title 1');
});

it('does not apply an answer to another locale', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    await generate();
    document.querySelector('[data-slot="sheet-content"] button[aria-label="Close"]').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).toBeNull());

    await selectLocale('it');
    await openPanel();

    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
    expect(field('seo_title_it').value).toBe('Vecchio titolo');
});

it('ignores an answer whose sources changed while it was pending', async () => {
    let respond;
    requestFetch.mockReturnValue(new Promise(resolve => { respond = resolve; }));
    await mount();
    await openPanel();
    buttonNamed('Generate').click();
    await nextTick();
    edit('title', 'Changed during the request');
    respond(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await vi.waitFor(() => expect(optionCards()).toHaveLength(3));

    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
});

it('waits for one request at a time', async () => {
    let respond;
    requestFetch.mockReturnValue(new Promise(resolve => { respond = resolve; }));
    await mount();
    await openPanel();
    buttonNamed('Generate').click();
    await nextTick();

    expect(buttonNamed('Generating…').disabled).toBe(true);
    buttonNamed('Generating…').click();
    expect(requestFetch).toHaveBeenCalledOnce();
    respond(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await vi.waitFor(() => expect(buttonNamed('Regenerate')).toBeTruthy());
});

it('shows the refusal or failure message, keeps the fields and allows a new attempt', async () => {
    requestFetch.mockResolvedValueOnce(new Response(JSON.stringify({ message: 'Fill in the content.', errors: { sources: ['Fill in the content.'] } }), { status: 422 }))
        .mockResolvedValueOnce(answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    buttonNamed('Generate').click();
    await vi.waitFor(() => expect(document.querySelector('[role="alert"]').textContent.trim()).toBe('Fill in the content.'));

    expect(optionCards()).toHaveLength(0);
    expect(field('seo_title').value).toBe('Old title');

    buttonNamed('Generate').click();
    await vi.waitFor(() => expect(optionCards()).toHaveLength(3));
    expect(document.querySelector('[role="alert"]')).toBeNull();
});

it('treats an answer without three filled options as unusable', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('En').slice(0, 2) }));
    await mount();
    await openPanel();
    buttonNamed('Generate').click();

    await vi.waitFor(() => expect(document.querySelector('[role="alert"]').textContent.trim()).toBe(en.admin.seo_suggestion.unusable));
    expect(optionCards()).toHaveLength(0);
});

it('shows the reason of an insufficient answer without options or an error', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'insufficient', reason: 'The content is too short.', options: [] }));
    await mount();
    await openPanel();
    await generate();

    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('The content is too short.');
    expect(optionCards()).toHaveLength(0);
    expect(document.querySelector('[role="alert"]')).toBeNull();
    expect(buttonNamed('Regenerate').disabled).toBe(false);
});

it('sends the chosen tone on generation and regeneration and invalidates prior suggestions', async () => {
    requestFetch.mockImplementation(async () => answer({ verdict: 'ok', reason: '', options: options('En') }));
    await mount();
    await openPanel();
    const select = document.querySelector('select');
    expect(select.value).toBe('professional');
    select.value = 'friendly';
    select.dispatchEvent(new Event('change', { bubbles: true }));
    await generate();
    expect(sentBody().tone).toBe('friendly');

    select.value = 'technical';
    select.dispatchEvent(new Event('change', { bubbles: true }));
    await nextTick();
    expect(optionCards().every(card => card.querySelector('button').disabled)).toBe(true);
    await generate('Regenerate');
    expect(sentBody(1).tone).toBe('technical');
    expect(sentBody(1).avoid).toEqual(options('En'));
});

it('saves guidelines and the default tone, restores the template and reopens with the saved tone', async () => {
    const settings = {
        markdown: 'Collectors', defaultTone: 'friendly', unfilled: false, canEdit: true, maxBytes: 20000,
        tones: { professional: 'admin.seo_suggestion.tones.professional', friendly: 'admin.seo_suggestion.tones.friendly' },
    };
    requestFetch.mockImplementation(async () => answer(settings));
    await mount();
    await openPanel();
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain(en.admin.seo_suggestion.guidelines_unfilled);
    buttonNamed('View site guidelines').click();
    await nextTick();
    const editor = document.querySelector('[data-slot="sheet-content"] textarea');
    editor.value = 'Collectors';
    editor.dispatchEvent(new Event('input', { bubbles: true }));
    buttonNamed('Save guidelines').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('SEO settings saved.'));
    expect(sentBody()).toEqual({ section: 'news', guidelines: 'Collectors' });
    expect(requestFetch.mock.calls[0][1].method).toBe('PUT');
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).not.toContain(en.admin.seo_suggestion.guidelines_unfilled);

    buttonNamed('Save as default').click();
    await vi.waitFor(() => expect(requestFetch).toHaveBeenCalledTimes(2));
    expect(sentBody(1)).toEqual({ section: 'news', tone: 'friendly' });
    expect(requestFetch.mock.calls[1][1].method).toBe('PATCH');
    await vi.waitFor(() => expect(buttonNamed('Save as default').disabled).toBe(false));
    document.querySelector('button[aria-label="Close"]').click();
    await nextTick();
    await openPanel();
    expect(document.querySelector('select').value).toBe('friendly');

    buttonNamed('Restore default').click();
    await vi.waitFor(() => expect(requestFetch).toHaveBeenCalledTimes(3));
    expect(requestFetch.mock.calls[2][1].method).toBe('DELETE');
});

it('keeps guidelines read-only for an operator without the editing role', async () => {
    await mount([], false);
    await openPanel();
    buttonNamed('View site guidelines').click();
    await nextTick();

    expect(document.querySelector('[data-slot="sheet-content"] textarea').readOnly).toBe(true);
    expect(buttonNamed('Save guidelines')).toBeUndefined();
    expect(buttonNamed('Restore default')).toBeUndefined();
    expect(buttonNamed('Save as default')).toBeUndefined();
    expect(buttonNamed('Generate').disabled).toBe(false);
});

it('shows a guidelines save failure without discarding the draft', async () => {
    requestFetch.mockResolvedValue(new Response(JSON.stringify({ message: 'Site guidelines must not exceed 6 bytes.' }), { status: 422 }));
    await mount();
    await openPanel();
    buttonNamed('View site guidelines').click();
    await nextTick();
    const editor = document.querySelector('[data-slot="sheet-content"] textarea');
    editor.value = 'My draft';
    editor.dispatchEvent(new Event('input', { bubbles: true }));
    buttonNamed('Save guidelines').click();
    await vi.waitFor(() => expect(document.querySelector('[role="alert"]').textContent.trim()).toBe('Site guidelines must not exceed 6 bytes.'));
    expect(editor.value).toBe('My draft');
    expect(buttonNamed('Generate').disabled).toBe(false);
});

it('loads saved progress on opening and exposes a native edit link without saving unsaved fields', async () => {
    window.history.replaceState(null, '', '/admin/edit/news/7?orderBy[]=title&orderType[]=desc');
    await mount();
    expect(progressFetch).not.toHaveBeenCalled();
    edit('seo_title', 'Unsaved SEO');
    await openPanel();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('Complete: 2/5'));

    const url = new URL(progressFetch.mock.calls[0][0], window.location.origin);
    expect(Object.fromEntries(url.searchParams)).toMatchObject({ section: 'news', locale: 'en', recordId: '7', 'orderBy[]': 'title', 'orderType[]': 'desc' });
    const link = document.querySelector('[data-slot="sheet-content"] a');
    expect(link.textContent.trim()).toBe('Next to fix');
    expect(link.getAttribute('href')).toBe('/admin/edit/news/8?seo_locale=en#seo_tab');
    expect(link.getAttribute('target')).toBeNull();
    expect(field('seo_title').value).toBe('Unsaved SEO');
    expect(requestFetch).not.toHaveBeenCalled();
});

it('reacts to locale changes, hides stale links while loading and ignores older responses', async () => {
    let respondEnglish;
    progressFetch.mockImplementationOnce(() => new Promise(resolve => { respondEnglish = resolve; }))
        .mockResolvedValueOnce(answer({ complete: 4, total: 5, nextUrl: null }));
    await mount();
    await openPanel();
    expect(buttonNamed('Next to fix').disabled).toBe(true);
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('Loading saved SEO progress…');
    await selectLocale('it');
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('Complete: 4/5'));
    expect(progressFetch.mock.calls[1][0]).toContain('locale=it');
    expect(buttonNamed('Next to fix').disabled).toBe(true);
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('No other items need SEO fixes in this language.');

    respondEnglish(answer({ complete: 1, total: 5, nextUrl: '/stale' }));
    await new Promise(resolve => setTimeout(resolve, 0));
    expect(document.querySelector('[data-slot="sheet-content"] a')).toBeNull();
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).toContain('Complete: 4/5');
});

it('shows progress request errors instead of claiming there are no candidates and refreshes when reopened', async () => {
    progressFetch.mockResolvedValueOnce(new Response(JSON.stringify({ message: 'Access denied.' }), { status: 403 }));
    await mount();
    await openPanel();
    await vi.waitFor(() => expect(document.querySelector('[role="alert"]').textContent).toBe('Access denied.'));
    expect(buttonNamed('Next to fix').disabled).toBe(true);
    expect(document.querySelector('[data-slot="sheet-content"]').textContent).not.toContain('No other items');
    document.querySelector('button[aria-label="Close"]').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).toBeNull());
    await openPanel();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"] a')).not.toBeNull());
    expect(progressFetch).toHaveBeenCalledTimes(2);
    expect(document.querySelector('[role="alert"]')).toBeNull();
});

it('uses the shared form guard for next-to-fix without discarding edits on an attempted or cancelled departure', async () => {
    requestFetch.mockResolvedValue(answer({ verdict: 'ok', reason: '', options: options('It') }));
    await mount();
    formProtection = await initEditPage();
    await selectLocale('it');
    await openPanel();
    await generate();
    optionCards()[0].querySelector('button').click();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"]')).toBeNull());
    await openPanel();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"] a')).not.toBeNull());
    await vi.waitFor(() => expect(formProtection.isDirty()).toBe(true));

    const link = document.querySelector('[data-slot="sheet-content"] a');
    let nativeLinkAllowed;
    link.addEventListener('click', event => {
        nativeLinkAllowed = !event.defaultPrevented;
        event.preventDefault(); // Test boundary: do not ask happy-dom to navigate to another document.
    });
    link.click();
    expect(nativeLinkAllowed).toBe(true);
    expect(link.getAttribute('href')).toBe('/admin/edit/news/8?seo_locale=en#seo_tab');

    // DOM evidence only: the browser owns the dialog and its confirm/cancel decision.
    // An attempted departure must keep protection and form/panel context intact if the operator cancels.
    for (let attempt = 0; attempt < 2; attempt++) {
        const unload = new Event('beforeunload', { cancelable: true });
        window.dispatchEvent(unload);
        expect(unload.defaultPrevented).toBe(true);
        expect([field('seo_title_it').value, field('seo_description_it').value]).toEqual(['It title 1', 'It description 1']);
        expect(document.querySelector('[data-slot="sheet-content"] a')).toBe(link);
    }
    expect(requestFetch).toHaveBeenCalledOnce();
});

it('does not request an unload warning just for switching locale or opening next-to-fix, or after reverting SEO edits', async () => {
    await mount();
    formProtection = await initEditPage();
    await selectLocale('it');
    await openPanel();
    await vi.waitFor(() => expect(document.querySelector('[data-slot="sheet-content"] a')).not.toBeNull());
    const blocked = () => {
        const unload = new Event('beforeunload', { cancelable: true });
        window.dispatchEvent(unload);
        return unload.defaultPrevented;
    };
    expect(blocked()).toBe(false);

    edit('seo_title_it', 'Manual translated SEO');
    await vi.waitFor(() => expect(blocked()).toBe(true));
    edit('seo_title_it', 'Vecchio titolo');
    await vi.waitFor(() => expect(blocked()).toBe(false));
});
