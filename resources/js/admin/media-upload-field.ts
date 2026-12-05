import { createApp, type App } from 'vue';
import AdminFileUpload from '../components/admin/AdminFileUpload.vue';
import { notifyError } from '../components/composable/useNotifier';
import { claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';
import { refreshMediaGallery } from './media-gallery';

/** Enhances the Media Library upload input of the edit page with its `accept` types and the texts its `data-texts` JSON carries. */
export function initMediaUploadField(root: ParentNode = document): App[] {
    return claimUnenhanced(root.querySelectorAll<HTMLInputElement>('input[data-admin-media-upload]')).map((input) => {
        const form = input.closest('form');
        const recordId = input.dataset.recordId ?? '';
        const section = input.dataset.section ?? '';
        const container = document.createElement('div');
        input.replaceWith(container);

        const app = createApp(AdminFileUpload, {
            id: input.id || 'file_upload_media',
            target: 'media',
            context: { form, recordId, section },
            texts: JSON.parse(input.dataset.texts ?? ''),
            accept: input.accept,
            multiple: true,
            onUploaded: (mediaType: string) => refreshMediaGallery(mediaType)
                .catch((error: Error) => notifyError(error.message)),
        });
        app.mount(container);
        registerAdminFieldCleanup(container, () => app.unmount());
        return app;
    });
}
