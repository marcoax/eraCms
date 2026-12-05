import { cleanupAdminFields, enhanceAdminFields } from './admin-fields';

/** The grid payload fields a `container_manager` preview needs. */
export interface PreviewMedia {
    title: string;
    file_name: string;
    media_type: string;
    cover_image: string;
    url: string | null;
}

/**
 * Shows the media just inserted in the saved-file row of its `container_manager` field, or
 * hides the row when the selection was cleared; the server renders it again on the next page load.
 * An image gets the dialog previews on its thumbnail and eye, a document the icon and a new-tab link.
 */
export function showFieldPreview(box: HTMLElement, media: PreviewMedia | null, viewLabel: string, closeLabel: string): void {
    box.querySelectorAll<HTMLElement>('[data-saved-file-image]').forEach(slot => cleanupAdminFields(slot));
    box.hidden = media === null;
    box.style.display = '';
    if (!media) {
        return;
    }

    const isImage = media.media_type === 'images';
    const title = media.title || media.file_name;
    box.querySelectorAll<HTMLElement>('[data-saved-file-image]').forEach((slot) => {
        if (!isImage) {
            slot.replaceChildren();
            return;
        }
        const preview = document.createElement('admin-image-preview');
        preview.setAttribute('src', media.url ?? '');
        preview.setAttribute('title', title);
        preview.setAttribute('label', viewLabel);
        preview.setAttribute('close-label', closeLabel);
        if (slot.dataset.savedFileImage === 'thumbnail') {
            preview.setAttribute('thumbnail', media.cover_image);
        }
        slot.replaceChildren(preview);
    });
    box.querySelectorAll<HTMLElement>('[data-saved-file-icon], [data-saved-file-doc]').forEach((element) => {
        element.hidden = isImage;
    });
    box.querySelector('[data-saved-file-doc]')?.setAttribute('href', isImage ? '' : media.url ?? '');
    const name = box.querySelector<HTMLElement>('[data-saved-file-name]');
    if (name) {
        name.textContent = title;
    }
    enhanceAdminFields(box);
}
