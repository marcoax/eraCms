import { afterEach, expect, it } from 'vitest';
import { createApp, h, nextTick } from 'vue';
import SeoInputComponent from './SeoInputComponent.vue';
import SeoTextComponent from './SeoTextComponent.vue';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

function mount(component) {
    document.body.innerHTML = '<div id="app"></div>';
    app = createApp({ render: () => h(component, { name: 'seo_title_it', maxChars: 10 }) });
    app.config.globalProperties.$t = (key) => key;
    app.mount('#app');
}

async function type(field, value) {
    field.value = value;
    field.dispatchEvent(new Event('input'));
    await nextTick();
}

it.each([
    ['input', SeoInputComponent],
    ['textarea', SeoTextComponent],
])('colours the bar of the %s at each threshold while typing, past the maximum too', async (tag, component) => {
    mount(component);
    const field = document.querySelector(tag);
    const bar = () => document.querySelector('.seo-counter-bar');
    const counter = () => document.querySelector('.seo-counter').textContent;

    expect([bar().dataset.level, bar().className.match(/bg-\w+/)?.[0], counter()]).toEqual(['empty', undefined, '0 / 10']);

    await type(field, 'abcd');
    expect([bar().dataset.level, bar().classList.contains('bg-warning'), counter()]).toEqual(['short', true, '4 / 10']);

    await type(field, 'abcde');
    expect([bar().dataset.level, bar().classList.contains('bg-primary')]).toEqual(['ok', true]);

    await type(field, 'abcdefghij');
    expect([bar().dataset.level, bar().style.width]).toEqual(['ok', '100%']);

    await type(field, 'abcdefghijk');
    expect([bar().dataset.level, bar().classList.contains('bg-destructive'), counter()]).toEqual(['over', true, '11 / 10']);
    expect(field.value).toBe('abcdefghijk');
    expect(field.getAttribute('aria-invalid')).toBe('false');
});
