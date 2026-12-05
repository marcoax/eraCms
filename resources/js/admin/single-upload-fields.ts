import { createApp, type App } from 'vue';
import AdminFileUpload from '../components/admin/AdminFileUpload.vue';
import { ariaAttributes, claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';
import { currentSection } from './admin-globals';

/** Enhances Blade upload fields: `server` ones write the uploaded name into their hidden field, `form` ones post the file with the form. */
export function initSingleUploadFields(root: ParentNode = document): App[] {
    return claimUnenhanced(root.querySelectorAll<HTMLInputElement>('input[data-admin-single-upload]')).map((input) => {
        const form = input.closest('form');
        const key = input.dataset.key ?? '';
        const destination = input.dataset.destination === 'form' ? 'form' : 'server';
        const field = Array.from(form?.querySelectorAll<HTMLInputElement>('input[type="hidden"]') ?? [])
            .find((candidate) => candidate.name === key);
        const container = document.createElement('div');
        input.replaceWith(container);

        const app = createApp(AdminFileUpload, {
            id: input.id || `file_upload_${key}`,
            target: 'single',
            destination,
            accept: input.accept,
            inputAttributes: ariaAttributes(input),
            ...(destination === 'form' ? { name: key } : {}),
            context: { form, model: input.dataset.model ?? '', recordId: input.dataset.recordId ?? '', key, section: currentSection() },
            texts: JSON.parse(input.dataset.texts ?? ''),
            onUploaded: (filename: string) => {
                if (field) {
                    field.value = filename;
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                }
            },
        });
        app.mount(container);
        registerAdminFieldCleanup(container, () => app.unmount());
        return app;
    });
}
