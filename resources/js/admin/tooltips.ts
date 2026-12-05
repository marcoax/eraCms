import { createApp, h } from 'vue';
import AdminTooltip from '../components/admin/AdminTooltip.vue';

/** Mount Blade tooltip triggers in injected HTML without compiling their contents as Vue templates. */
export function mountAdminTooltips(root: ParentNode): () => void {
    const apps = Array.from(root.querySelectorAll('admin-tooltip')).map((element) => {
        const trigger = element.firstElementChild;
        if (!trigger) {
            return null;
        }

        const attributes = Object.fromEntries(Array.from(trigger.attributes, ({ name, value }) => [name, value]));
        const html = trigger.innerHTML;
        const container = document.createElement('span');
        container.className = 'contents';
        element.replaceWith(container);
        const app = createApp({
            render: () => h(AdminTooltip, {
                text: element.getAttribute('text') ?? '',
                side: (element.getAttribute('side') ?? 'bottom') as 'top' | 'right' | 'bottom' | 'left',
            }, { default: () => h(trigger.tagName.toLowerCase(), { ...attributes, innerHTML: html }) }),
        });
        app.mount(container);
        return app;
    });

    return () => apps.forEach((app) => app?.unmount());
}
