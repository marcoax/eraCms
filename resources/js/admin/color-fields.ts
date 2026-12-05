import { createApp } from 'vue';
import BaseInputColor from '../components/BaseComponent/BaseInputColor.vue';
import { ariaAttributes, claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';

/**
 * Replaces the Blade `color` inputs with a Vue color field (hex text, native picker and preview) that
 * submits the same field name and value. The modal form renders `BaseInputColor` itself.
 */
export function initColorFields(root: ParentNode = document): void {
    claimUnenhanced(root.querySelectorAll<HTMLInputElement>('.color-picker > input[name]')).forEach((input) => {
        const wrapper = input.parentElement as HTMLElement;
        const container = document.createElement('div');
        wrapper.replaceWith(container);

        const app = createApp(BaseInputColor, {
            name: input.name,
            clearable: input.dataset.clearable !== 'false',
            id: input.id || undefined,
            ...ariaAttributes(input),
            modelValue: input.value,
            class: input.className,
        });
        app.mount(container);
        registerAdminFieldCleanup(container, () => app.unmount());
    });
}
