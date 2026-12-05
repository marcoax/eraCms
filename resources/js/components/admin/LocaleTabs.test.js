import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick, ref } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import LocaleTabs from './LocaleTabs.vue';
import { TabsContent } from './ui/tabs';
import en from '../../admin/lang/en.json';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

const tab = (locale) => document.querySelector(`[role="tab"][data-tab-value="${locale}"]`);
const panel = (locale) => document.querySelector(`[role="tabpanel"][data-tab-value="${locale}"]`);

async function select(locale) {
    tab(locale).dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
}

/** Mounts like the edit page: the markup comes from Blade and is compiled by the root app. */
it('shows one language at a time and keeps every language in the form', async () => {
    document.body.innerHTML = `<div id="app"><form>
        <locale-tabs :locales="{&quot;en&quot;:&quot;English&quot;,&quot;it&quot;:&quot;Italiano&quot;}" label="Language" heading="Search engines">
            <tabs-content value="en" force-mount><input name="seo_title" value="English"></tabs-content>
            <tabs-content value="it" force-mount><input name="seo_title_it" value="Italiano"></tabs-content>
        </locale-tabs>
    </form></div>`;
    app = createApp({ components: { LocaleTabs, TabsContent } });
    app.mount('#app');

    expect(document.querySelector('[role="tablist"]').getAttribute('aria-label')).toBe('Language');
    expect(document.querySelector('h2').textContent.trim()).toBe('Search engines');
    expect([tab('en').textContent.trim(), tab('en').title]).toEqual(['en', 'English']);
    expect([panel('en').dataset.state, panel('it').dataset.state]).toEqual(['active', 'inactive']);

    await select('it');

    expect([panel('en').dataset.state, panel('it').dataset.state]).toEqual(['inactive', 'active']);
    const sent = new FormData(document.querySelector('form'));
    expect([sent.get('seo_title'), sent.get('seo_title_it')]).toEqual(['English', 'Italiano']);
});

it('works as a bare selector bound to a locale held elsewhere', async () => {
    const locale = ref('en');
    document.body.innerHTML = '<div id="app"></div>';
    app = createApp({
        components: { LocaleTabs },
        setup: () => ({ locale }),
        template: '<LocaleTabs v-model="locale" :locales="{ en: \'EN\', it: \'IT\' }" label="Language" />',
    });
    app.mount('#app');

    expect(document.querySelector('[role="tabpanel"]')).toBeNull();
    await select('it');
    expect(locale.value).toBe('it');

    locale.value = 'en';
    await nextTick();
    expect(tab('en').getAttribute('aria-selected')).toBe('true');
});

it('starts in the SEO locale supplied by a next-to-fix link and still lets the operator select another locale', async () => {
    document.body.innerHTML = `<div id="app">
        <locale-tabs model-value="it" :locales="{en: 'English', it: 'Italiano'}" label="Language" />
    </div>`;
    app = createApp({ components: { LocaleTabs } });
    app.mount('#app');
    expect(tab('it').getAttribute('aria-selected')).toBe('true');

    await select('en');

    expect(tab('en').getAttribute('aria-selected')).toBe('true');
});

it.each([false, true])('shows named language statuses and follows unsaved fields, shared exclusion=%s', async shared => {
    const statuses = {
        en: { label: 'English', status: 'complete', title: 'seo_title', description: 'seo_description', noIndex: 'seo_no_index' },
        it: { label: 'Italiano', status: 'missing', title: 'seo_title_it', description: 'seo_description_it', noIndex: shared ? 'seo_no_index' : 'seo_no_index_it' },
    };
    document.body.innerHTML = `<div id="app"><form>
        <locale-tabs :locales="{ en: 'English', it: 'Italiano' }" label="Language" heading="Search engines" description="Manage how each language appears in search results." :seo-statuses="${JSON.stringify(statuses).replaceAll('"', '&quot;')}">
            <template v-slot:actions="{ locale }"><span class="action">{{ locale }}</span></template>
            <template v-slot="{ locale }">
                <tabs-content value="en" force-mount><input name="seo_title" value="Title"><textarea name="seo_description">Description</textarea><input type="hidden" name="seo_no_index" value="0"><input type="checkbox" name="seo_no_index" value="1"></tabs-content>
                <tabs-content value="it" force-mount><input name="seo_title_it" value=""><textarea name="seo_description_it"></textarea>${shared ? '' : '<input type="checkbox" name="seo_no_index_it" value="1">'}</tabs-content>
            </template>
        </locale-tabs>
    </form></div>`;
    app = createApp({ components: { LocaleTabs, TabsContent } });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    const status = locale => tab(locale).querySelector('.seo-status').textContent.trim();
    const edit = async (name, value, event = 'input') => {
        const control = document.querySelector(`[name="${name}"]:not([type="hidden"])`);
        if (control.type === 'checkbox') {
            control.checked = value;
        } else {
            control.value = value;
        }
        control.dispatchEvent(new Event(event, { bubbles: true }));
        await nextTick();
    };

    expect([status('en'), status('it')]).toEqual(['Complete', 'Missing']);
    expect(document.querySelector('.action').textContent).toBe('en');
    expect(document.querySelector('h2 + p').textContent).toBe('Manage how each language appears in search results.');
    expect(tab('en').textContent).toContain('English');
    expect(tab('it').textContent).toContain('Italiano');

    await edit('seo_title_it', 'Titolo');
    expect(status('it')).toBe('Incomplete');
    await edit('seo_description_it', 'Descrizione');
    expect(status('it')).toBe('Complete');
    await edit(shared ? 'seo_no_index' : 'seo_no_index_it', true, 'change');
    expect(status('it')).toBe('Hidden');
    expect(status('en')).toBe(shared ? 'Hidden' : 'Complete');
    await edit(shared ? 'seo_no_index' : 'seo_no_index_it', false, 'change');
    expect([status('en'), status('it')]).toEqual(['Complete', 'Complete']);
    const beforeSwitch = [...new FormData(document.querySelector('form')).entries()];

    await select('it');
    expect(document.querySelector('.action').textContent).toBe('it');
    expect([...new FormData(document.querySelector('form')).entries()]).toEqual(beforeSwitch);
});
