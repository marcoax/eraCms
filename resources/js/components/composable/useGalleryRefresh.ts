import { ref, watch } from 'vue';
import { refreshMediaGallery } from '../../admin/media-gallery';
import { useModalViewStore } from '../../admin/store/useModalViewStore';

/** Retry only the gallery GET after a successful media save, never the media submission. */
export function useGalleryRefresh(name: string) {
    const modalStore = useModalViewStore();
    const galleryToRetry = ref('');

    watch(() => modalStore.state.open, open => {
        if (open && modalStore.state.owner === name) {
            galleryToRetry.value = '';
        }
    }, { flush: 'sync' });

    async function refresh(collection: string): Promise<void> {
        modalStore.state.processing = true;
        try {
            await refreshMediaGallery(collection);
            galleryToRetry.value = '';
        } catch {
            galleryToRetry.value = collection;
        } finally {
            modalStore.state.processing = false;
        }
    }

    return { galleryToRetry, refresh };
}
