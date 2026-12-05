import { createApp, h, type Ref } from 'vue';
import LocaleTabs from '../components/admin/LocaleTabs.vue';
import { TabsContent } from '../components/admin/ui/tabs';

/**
 * Mount the language selector in injected HTML without compiling translated field values as Vue
 * templates. `locale` outlives the forms, so the next one opens on the language last chosen.
 */
export function mountLocaleTabs(root: ParentNode, locale: Ref<string | undefined>): () => void {
    const apps = Array.from(root.querySelectorAll('locale-tabs')).map((element) => {
        const locales = JSON.parse(element.getAttribute(':locales') ?? '{}') as Record<string, string>;
        const children = Array.from(element.children).map((child) => child.tagName === 'TABS-CONTENT'
            ? () => h(TabsContent, { value: child.getAttribute('value') ?? '', forceMount: true, lang: child.getAttribute('lang'), class: child.getAttribute('class') }, () => h('div', { class: 'contents', innerHTML: child.innerHTML }))
            : () => h('div', { class: 'contents', innerHTML: child.outerHTML }));
        const container = document.createElement('div');
        element.replaceWith(container);
        const app = createApp({
            render: () => h(LocaleTabs, {
                locales,
                label: element.getAttribute('label') ?? '',
                heading: element.getAttribute('heading') ?? '',
                modelValue: locale.value,
                'onUpdate:modelValue': (value: string | undefined) => { locale.value = value; },
            }, { default: () => children.map((child) => child()) }),
        });
        app.mount(container);
        return app;
    });

    return () => apps.forEach((app) => app.unmount());
}
