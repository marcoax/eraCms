import { createApp } from 'vue';
import AdminMapField from '../components/admin/AdminMapField.vue';
import { ariaAttributes, claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';

type MapConfig = { latField: string; lngField: string };

/**
 * Replaces the Blade map placeholders with a Vue Google Maps picker (address search, draggable
 * marker) that submits the chosen position under the field names of its `data-config`.
 */
export function initMapFields(root: ParentNode = document): void {
    claimUnenhanced(root.querySelectorAll<HTMLElement>('[data-admin-map]')).forEach((placeholder) => {
        const container = document.createElement('div');
        placeholder.replaceWith(container);

        const app = createApp(AdminMapField, {
            ...(JSON.parse(placeholder.dataset.config ?? '{}') as MapConfig),
            lat: placeholder.dataset.lat ?? '',
            lng: placeholder.dataset.lng ?? '',
            messages: JSON.parse(placeholder.dataset.messages ?? '{}'),
            ...ariaAttributes(placeholder),
        });
        app.mount(container);
        registerAdminFieldCleanup(container, () => app.unmount());
    });
}
