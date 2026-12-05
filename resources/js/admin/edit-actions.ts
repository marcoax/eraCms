import { notify } from '../components/composable/useNotifier';
import { adminRequest } from './admin-request';
import { adminServerPath, currentSection } from './admin-globals';
import i18n from './i18n/i18n';

const { t } = i18n.global;

/** Clears an image field of the current record; the link id is `delete-{field}-{id}`. */
export async function deleteImage(link: HTMLElement): Promise<void> {
    const [, field, id] = link.id.split('-');
    const result = await adminRequest({
        url: `${adminServerPath()}/api/list-field/${currentSection()}/${id}`,
        method: 'PATCH',
        data: { field, value: '', locale: link.dataset.locale ?? '' },
        confirm: { title: t('admin.dialog.delete_image'), destructive: true },
    });
    if (!result.ok) {
        return;
    }

    document.querySelectorAll<HTMLInputElement>(`input[name="${field}"]`).forEach((input) => {
        input.value = '';
        input.dispatchEvent(new Event('admin-field-saved', { bubbles: true }));
    });
    notify(result.message);
    const box = document.getElementById(`box_${field}_${id}`);
    if (box) {
        box.style.display = 'none';
    }
}

/**
 * Deletes a record from its list box through `url`, by default the link's `data-url`,
 * after confirming with `title`; the link id `delete_{model}_{id}` names the box to remove.
 */
export async function deleteItem(link: HTMLElement, url = link.dataset.url ?? '', title = t('admin.dialog.delete_media')): Promise<void> {
    const [, model, id] = link.id.split('_');
    const result = await adminRequest({
        url,
        method: 'DELETE',
        confirm: { title, destructive: true },
    });
    if (!result.ok) {
        return;
    }

    notify(result.message);
    // Remove the box, so the gallery order no longer sends it.
    document.getElementById(`box_${model}_${id}`)?.remove();
}

/** Writes the chosen image id into the relation field and marks that thumbnail active. */
export function initImageRelationList(): void {
    const thumbnails = document.querySelectorAll<HTMLElement>('[data-image-relation]');
    thumbnails.forEach((thumbnail) => thumbnail.addEventListener('click', () => {
        const targetField = thumbnail.dataset.imageRelation ?? '';
        const target = document.getElementById(targetField) as HTMLInputElement | null;
        if (target) {
            target.value = thumbnail.dataset.imageId ?? '';
        }
        document.querySelectorAll<HTMLElement>(`[data-image-relation="${targetField}"]`).forEach((sibling) => {
            sibling.classList.remove('active');
            sibling.classList.add('inactive');
        });
        thumbnail.classList.add('active');
    }));
}

/** Delegates deletion links, including links rendered later. */
export function initEditActions(signal?: AbortSignal): void {
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const image = target.closest<HTMLElement>('[data-delete-image]');
        if (image) {
            event.preventDefault();
            void deleteImage(image);
        }
        const item = target.closest<HTMLElement>('[data-delete-block]');
        if (item) {
            event.preventDefault();
            void deleteItem(item, item.dataset.url, t('admin.dialog.delete_item'));
        }
    }, { signal });
}

/** Mirrors focus on the file inputs as `has-focus`, which the admin form styles use. */
export function initFileFocus(): void {
    document.querySelectorAll<HTMLInputElement>('.form-file input[type="file"]').forEach((input) => {
        input.addEventListener('focus', () => input.classList.add('has-focus'));
        input.addEventListener('blur', () => input.classList.remove('has-focus'));
    });
}
