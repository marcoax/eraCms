import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import LocaleTabs from './LocaleTabs.vue';
import SeoPlaceholderNotice from './SeoPlaceholderNotice.vue';
import en from '../../admin/lang/en.json';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

it('notices Placeholder Content only on the flagged locale', async () => {
    document.body.innerHTML = `<div id="app">
        <locale-tabs :locales="{ en: 'English', it: 'Italiano' }" label="Language" heading="Search engines">
            <template v-slot="{ locale }"><seo-placeholder-notice :locale="locale" :placeholder-locales="['it']"></seo-placeholder-notice></template>
        </locale-tabs>
    </div>`;
    app = createApp({ components: { LocaleTabs, SeoPlaceholderNotice } });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    const notice = () => Array.from(document.querySelectorAll('[role="status"]')).find(element => element.textContent.includes('placeholder text'));

    expect(notice()).toBeUndefined();
    document.querySelector('[role="tab"][data-tab-value="it"]').dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 }));
    await nextTick();
    expect(notice()).toBeTruthy();
});
