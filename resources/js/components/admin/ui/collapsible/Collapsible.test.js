import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import mitt from 'mitt';
import { Collapsible, CollapsibleTrigger, CollapsibleContent } from './index';
import ProductAttributeGroupItem from '../../Attribute/ProductAttributeGroupItem.vue';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

async function render(template, data = {}) {
    document.body.innerHTML = `<div id="app"><form>${template}</form></div>`;
    app = createApp({
        components: { Collapsible, CollapsibleTrigger, CollapsibleContent, ProductAttributeGroupItem },
        data: () => data
    });
    app.mount('#app');
    await nextTick();
    await nextTick();
}

async function toggle(trigger) {
    trigger.click();
    await nextTick();
    await nextTick();
}

it('keeps translated fields mounted and submitted while language boxes open independently', async () => {
    await render(`
        <collapsible :unmount-on-hide="false">
            <collapsible-trigger aria-controls="language_box_it_main_faq_1">Italiano</collapsible-trigger>
            <collapsible-content as-child><div id="language_box_it_main_faq_1"><input name="title_it" value="Titolo"></div></collapsible-content>
        </collapsible>
        <collapsible :unmount-on-hide="false">
            <collapsible-trigger aria-controls="language_box_it_seo_faq_1">Italiano SEO</collapsible-trigger>
            <collapsible-content as-child><div id="language_box_it_seo_faq_1"><textarea name="seo_title_it">SEO</textarea></div></collapsible-content>
        </collapsible>
    `);
    const [trigger, seoTrigger] = document.querySelectorAll('button');
    const content = document.getElementById(trigger.getAttribute('aria-controls'));
    const input = content.querySelector('input');
    const submit = vi.fn((event) => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);

    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    expect(seoTrigger.getAttribute('aria-expanded')).toBe('false');
    expect(content.dataset.state).toBe('closed');
    expect(content.hasAttribute('hidden')).toBe(true);
    expect(input.value).toBe('Titolo');
    expect(new FormData(document.querySelector('form')).get('title_it')).toBe('Titolo');

    await toggle(trigger);
    expect(trigger.getAttribute('aria-expanded')).toBe('true');
    expect(content.hasAttribute('hidden')).toBe(false);
    expect(seoTrigger.getAttribute('aria-expanded')).toBe('false');
    input.value = 'Unsaved translation';

    await toggle(trigger);
    expect(content.dataset.state).toBe('closed');
    expect(content.querySelector('input')).toBe(input);
    expect(new FormData(document.querySelector('form')).get('title_it')).toBe('Unsaved translation');
    expect(submit).not.toHaveBeenCalled();
});

it('keeps attribute selection and event behavior across closing and reopening a group', async () => {
    const emitter = mitt();
    vi.stubGlobal('emitterHub', emitter);
    const update = vi.fn();
    emitter.on('update-item-group', update);
    await render('<product-attribute-group-item :group="group"></product-attribute-group-item>', {
        group: { id: 7, name: 'Size', attributes: [{ id: 11, name: 'Large' }] }
    });
    const trigger = document.querySelector('button');
    const content = document.getElementById(trigger.getAttribute('aria-controls'));
    const checkbox = content.querySelector('input');

    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    expect(content.hasAttribute('hidden')).toBe(true);
    expect(checkbox.checked).toBe(false);

    await toggle(trigger);
    checkbox.click();
    await nextTick();
    expect(update).toHaveBeenCalledWith({ item: { id: 11, name: 'Large', group: 'Size' }, checked: true });

    await toggle(trigger);
    expect(content.querySelector('input')).toBe(checkbox);
    expect(checkbox.checked).toBe(true);
    await toggle(trigger);
    expect(checkbox.checked).toBe(true);
});

it('does not render an attribute group without attributes', async () => {
    await render('<product-attribute-group-item :group="group"></product-attribute-group-item>', {
        group: { id: 7, name: 'Empty', attributes: [] }
    });

    expect(document.querySelector('button')).toBeNull();
    expect(document.querySelector('[data-slot="collapsible-content"]')).toBeNull();
});
