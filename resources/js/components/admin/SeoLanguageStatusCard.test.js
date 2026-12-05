import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import LocaleTabs from './LocaleTabs.vue';
import SeoLanguageStatusCard from './SeoLanguageStatusCard.vue';
import SeoInputComponent from '../BaseComponent/SeoInputComponent.vue';
import SeoTextComponent from '../BaseComponent/SeoTextComponent.vue';
import { TabsContent } from './ui/tabs';
import en from '../../admin/lang/en.json';
import itMessages from '../../admin/lang/it.json';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

async function mount({ shared = false, language = 'en' } = {}) {
    const locales = {
        en: { label: 'English', status: 'complete', title: 'seo_title', description: 'seo_description', noIndex: 'seo_no_index' },
        it: { label: 'Italiano', status: 'missing', title: 'seo_title_it', description: 'seo_description_it', noIndex: shared ? 'seo_no_index' : 'seo_no_index_it' },
    };
    const encoded = JSON.stringify(locales).replaceAll('"', '&quot;');
    document.body.innerHTML = `<div id="app"><form>
        <locale-tabs :locales="{ en: 'English', it: 'Italiano' }" label="Language" heading="Search engines">
            <template v-slot="{ locale, selectLocale }">
                <seo-language-status-card :locales="${encoded}" :locale="locale" @select="selectLocale($event)"></seo-language-status-card>
                <tabs-content value="en" force-mount>
                    <seo-input-component name="seo_title" model-value="Title"></seo-input-component>
                    <seo-text-component name="seo_description" model-value="Description"></seo-text-component>
                    <input type="hidden" name="seo_no_index" value="0"><input type="checkbox" name="seo_no_index" value="1">
                </tabs-content>
                <tabs-content value="it" force-mount>
                    <seo-input-component name="seo_title_it" model-value=""></seo-input-component>
                    <seo-text-component name="seo_description_it" model-value=""></seo-text-component>
                    ${shared ? '' : '<input type="hidden" name="seo_no_index_it" value="0"><input type="checkbox" name="seo_no_index_it" value="1">'}
                </tabs-content>
            </template>
        </locale-tabs>
    </form></div>`;
    app = createApp({ components: { LocaleTabs, SeoLanguageStatusCard, SeoInputComponent, SeoTextComponent, TabsContent } });
    app.use(createI18n({ legacy: false, locale: language, messages: { en, it: itMessages } }));
    app.mount('#app');
    await nextTick();
}

const row = code => [...document.querySelectorAll('section button')].find(button => button.textContent.includes(code === 'en' ? 'English' : 'Italiano'));
const field = name => document.querySelector(`[name="${name}"]:not([type="hidden"])`);
const sent = () => [...new FormData(document.querySelector('form')).entries()];
async function edit(name, value) {
    field(name).value = value;
    field(name).dispatchEvent(new Event('input', { bubbles: true }));
    await nextTick();
}
async function hide(name, checked) {
    field(name).checked = checked;
    field(name).dispatchEvent(new Event('change', { bubbles: true }));
    await nextTick();
}

it('uses server initial statuses and synchronizes both selection controls without changing any posted values', async () => {
    await mount();
    expect(row('en').textContent).toContain('Complete');
    expect(row('it').textContent).toContain('Missing');
    const before = sent();

    row('it').click();
    await nextTick();
    expect(document.querySelector('[role="tab"][data-tab-value="it"]').getAttribute('aria-selected')).toBe('true');
    expect(document.querySelector('[role="tabpanel"][data-tab-value="it"]').dataset.state).toBe('active');
    expect(row('it').getAttribute('aria-pressed')).toBe('true');
    expect(sent()).toEqual(before);

    document.querySelector('[role="tab"][data-tab-value="en"]').dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
    expect(row('en').getAttribute('aria-pressed')).toBe('true');
    expect(sent()).toEqual(before);
});

it('updates from unsaved fields, whitespace, long values and both clear buttons, preserving other locales', async () => {
    await mount();
    await edit('seo_title_it', ' \t\n ');
    expect(row('it').textContent).toContain('Missing');
    await edit('seo_title_it', '\u00a0\u2003\ufeff');
    await edit('seo_description_it', '\u0085');
    expect(row('it').textContent).toContain('Missing');
    await edit('seo_title_it', 'Titolo');
    expect(row('it').textContent).toContain('Incomplete');
    await edit('seo_description_it', 'D'.repeat(500));
    expect(row('it').textContent).toContain('Complete');
    expect(field('seo_description_it').value).toBe('D'.repeat(500));

    row('it').click();
    await nextTick();
    const italianPanel = document.querySelector('[role="tabpanel"][data-tab-value="it"]');
    const clearButtons = italianPanel.querySelectorAll('button[aria-label="Clear"]');
    expect(clearButtons).toHaveLength(2);
    clearButtons[0].click();
    await nextTick();
    await nextTick();
    expect(row('it').textContent).toContain('Incomplete');
    clearButtons[1].click();
    await nextTick();
    await nextTick();
    expect(row('it').textContent).toContain('Missing');
    expect(sent()).toEqual([
        ['seo_title', 'Title'], ['seo_description', 'Description'], ['seo_no_index', '0'],
        ['seo_title_it', ''], ['seo_description_it', ''], ['seo_no_index_it', '0'],
    ]);
});

it.each([false, true])('gives Hidden precedence and restores completion with shared=%s exclusion', async (shared) => {
    await mount({ shared });
    await hide(shared ? 'seo_no_index' : 'seo_no_index_it', true);
    expect(row('it').textContent).toContain('Hidden');
    expect(row('en').textContent).toContain(shared ? 'Hidden' : 'Complete');
    await edit('seo_title_it', 'Title while hidden');
    expect(row('it').textContent).toContain('Hidden');
    await hide(shared ? 'seo_no_index' : 'seo_no_index_it', false);
    expect(row('it').textContent).toContain('Incomplete');
    expect(row('en').textContent).toContain('Complete');
});

it('renders translated labels rather than translation keys', async () => {
    await mount({ language: 'it' });
    expect(document.querySelector('section h3').textContent).toContain('Stato SEO per lingua');
    expect(row('en').textContent).toContain('Completo');
    expect(row('it').textContent).toContain('Mancante');
    expect(document.querySelector('section').textContent).not.toContain('admin.seo.');
});
