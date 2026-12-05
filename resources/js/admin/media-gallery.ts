import { useDraggable } from 'vue-draggable-plus';
import { notifyError } from '../components/composable/useNotifier';
import { claimUnenhanced, cleanupAdminFields, enhanceAdminFields, registerAdminFieldCleanup } from './admin-fields';
import { adminRequest } from './admin-request';
import { deleteItem } from './edit-actions';
import { attachedMediaUrl } from './admin-globals';
import i18n from './i18n/i18n';

const GALLERY_IDS: Record<string, string> = { images: 'simpleGallery', docs: 'simpleDocGallery' };
const SORTABLE_ITEM = 'li:not(.sort-disabled)';
const DRAG_HANDLE = '[data-role="drag-media"]';

type GalleryPublicationState = {
    refreshes: number;
    images: Map<number, { published: boolean; pending: boolean }>;
};

const galleryPublicationStates = new WeakMap<HTMLElement, GalleryPublicationState>();

/** Keeps publication saves by image ID across switch replacements; completed saves live only until in-flight refreshes finish. */
function galleryPublicationState(list: HTMLElement): GalleryPublicationState {
    let state = galleryPublicationStates.get(list);
    if (!state) {
        state = { refreshes: 0, images: new Map() };
        galleryPublicationStates.set(list, state);
    }
    return state;
}

/** Applies publication saves to the current switches, including replacements from an older gallery response. */
function syncPublicationSwitches(list: HTMLElement, state: GalleryPublicationState): void {
    list.querySelectorAll<HTMLElement>('[data-role="publish-media"]').forEach((toggle) => {
        const image = state.images.get(Number(toggle.dataset.mediaId));
        if (!image) {
            return;
        }
        toggle.setAttribute('aria-checked', String(image.published));
        if (image.pending) {
            toggle.dataset.pending = 'true';
        } else {
            delete toggle.dataset.pending;
        }
    });
}

function sortableItems(list: HTMLElement): HTMLElement[] {
    return Array.from(list.querySelectorAll<HTMLElement>(`:scope > ${SORTABLE_ITEM}`));
}

/** Keeps hidden media in their original slots while the visible media are reordered. */
function replaceVisibleOrder(previousOrder: HTMLElement[], visibleOrder: HTMLElement[]): HTMLElement[] {
    let index = 0;
    return previousOrder.map((item) => item.hidden ? item : visibleOrder[index++]);
}

function updateMoveButtons(list: HTMLElement): void {
    const items = sortableItems(list).filter((item) => !item.hidden);
    const saving = list.getAttribute('aria-busy') === 'true';
    items.forEach((item, index) => {
        item.querySelectorAll<HTMLElement>('[data-role="move-media"]').forEach((button) => {
            const neighbour = items[button.dataset.direction === 'up' ? index - 1 : index + 1];
            if (saving || !neighbour) {
                button.setAttribute('aria-disabled', 'true');
            } else {
                button.removeAttribute('aria-disabled');
            }
        });
    });
}

/** Filters both galleries by the upload category only while their filter toggle is pressed. */
function applyMediaCategoryFilter(form: HTMLFormElement): void {
    const active = form.querySelector('[data-media-filter]')?.getAttribute('aria-pressed') === 'true';
    const category = Array.from(form.querySelectorAll<HTMLInputElement>('[name="myImgType"]')).find((input) => input.checked)?.value ?? '';
    Object.values(GALLERY_IDS).forEach((id) => {
        const list = form.querySelector<HTMLElement>(`#${id}`);
        if (!list) {
            return;
        }
        const items = sortableItems(list);
        items.forEach((item) => { item.hidden = active && (item.dataset.mediaCategory ?? '') !== category; });
        list.querySelectorAll<HTMLElement>('.sort-disabled:not([data-media-filter-empty])').forEach((empty) => { empty.hidden = active; });
        const filteredEmpty = list.querySelector<HTMLElement>('[data-media-filter-empty]');
        if (filteredEmpty) {
            filteredEmpty.hidden = !active || items.some((item) => !item.hidden);
        }
        updateMoveButtons(list);
    });
}

/** The media ids of the items in their order: `box_media_12` → `media[]=12`. */
function sortPayload(items: HTMLElement[]): URLSearchParams {
    const query = new URLSearchParams();
    items.forEach((item) => {
        const match = /_(\d+)$/.exec(item.id);
        if (match) {
            query.append('media[]', match[1]);
        }
    });
    return query;
}

/** Rolls a failed sort back only while the gallery still owns every row in its snapshot. */
async function saveOrder(list: HTMLElement, previousOrder: HTMLElement[], signal: AbortSignal): Promise<void> {
    const result = await adminRequest({ url: list.dataset.sortUrl ?? '', method: 'POST', data: sortPayload(sortableItems(list)), notifyError: false });
    if (!result.ok) {
        if (!signal.aborted && previousOrder.every(item => item.parentElement === list)) {
            list.append(...previousOrder);
        }
        notifyError(i18n.global.t('admin.message.gallery_order_not_saved'));
    }
}

/** Moves a media one place up or down and returns the previous order to restore if saving fails. */
function moveItem(list: HTMLElement, button: HTMLElement): HTMLElement[] | null {
    const previousOrder = sortableItems(list);
    const items = previousOrder.filter((item) => !item.hidden);
    const item = button.closest<HTMLElement>(SORTABLE_ITEM);
    const index = item ? items.indexOf(item) : -1;
    const neighbourIndex = button.dataset.direction === 'up' ? index - 1 : index + 1;
    const neighbour = items[neighbourIndex];
    if (!item || index < 0 || !neighbour) {
        return null;
    }
    [items[index], items[neighbourIndex]] = [items[neighbourIndex], items[index]];
    list.append(...replaceVisibleOrder(previousOrder, items));
    button.focus();
    return previousOrder;
}

/**
 * Publishes or hides an image at once. The switch moves before the save and goes back to the confirmed state
 * when it fails; while a save is pending further clicks on the same image are ignored.
 */
async function togglePublication(list: HTMLElement, toggle: HTMLElement): Promise<void> {
    const url = list.dataset.publicationUrl;
    const state = galleryPublicationState(list);
    const mediaId = Number(toggle.dataset.mediaId);
    if (!url || state.images.get(mediaId)?.pending) {
        return;
    }
    const wasPublished = toggle.getAttribute('aria-checked') === 'true';
    const image = { published: !wasPublished, pending: true };
    state.images.set(mediaId, image);
    syncPublicationSwitches(list, state);
    const result = await adminRequest({
        url, method: 'PATCH', data: { media: mediaId, is_active: wasPublished ? 0 : 1 }, notifyError: false,
    });
    image.pending = false;
    image.published = result.ok ? !wasPublished : wasPublished;
    syncPublicationSwitches(list, state);
    if (state.refreshes === 0) {
        state.images.delete(mediaId);
    }
    if (!result.ok) {
        notifyError(i18n.global.t('admin.message.image_publication_not_saved'));
    }
}

/**
 * Reloads the items of the image or document gallery of the page's record from the URL its `<ul>` carries, and
 * enhances them; a page without that gallery has nothing to reload. The `<ul>` stays, so it keeps its Sortable
 * instance and its delete listener. A failed reload leaves the gallery as it was and rejects; the upload caller
 * owns the error feedback (toast for direct uploads, inline for the cropper).
 */
export async function refreshMediaGallery(mediaType: string): Promise<void> {
    const gallery = document.getElementById(GALLERY_IDS[mediaType] ?? '');
    if (!gallery?.dataset.refreshUrl) {
        return;
    }
    const publication = galleryPublicationState(gallery);
    publication.refreshes++;
    try {
        const result = await adminRequest<string>({ url: gallery.dataset.refreshUrl, responseFormat: 'html', notifyError: false });
        if (!result.ok) {
            throw new Error(i18n.global.t('admin.message.gallery_refresh_failed'));
        }
        Array.from(gallery.children).forEach(child => cleanupAdminFields(child));
        gallery.innerHTML = result.data ?? '';
        syncPublicationSwitches(gallery, publication);
        enhanceAdminFields(gallery);
        const form = gallery.closest('form');
        if (form) {
            applyMediaCategoryFilter(form);
        }
    } finally {
        publication.refreshes--;
        if (publication.refreshes === 0) {
            publication.images.forEach((image, mediaId) => {
                if (!image.pending) {
                    publication.images.delete(mediaId);
                }
            });
        }
    }
}

/**
 * Makes the image and document galleries of the edit page sortable, by dragging their handle or with the
 * up/down buttons, and wires their delete links and the publication switch of the images. The new order is saved through `updateMediaSortList`; when
 * saving fails the gallery goes back to the order it had before the move. A deleted media leaves the gallery
 * only once the server confirms it.
 */
export function initMediaGalleries(root: ParentNode = document): void {
    claimUnenhanced(root.querySelectorAll<HTMLButtonElement>('[data-media-filter]')).forEach((button) => {
        const form = button.closest('form');
        if (!form) {
            return;
        }
        const controller = new AbortController();
        registerAdminFieldCleanup(button, () => controller.abort());
        button.addEventListener('click', () => {
            button.setAttribute('aria-pressed', String(button.getAttribute('aria-pressed') !== 'true'));
            applyMediaCategoryFilter(form);
        }, { signal: controller.signal });
        button.closest('fieldset')?.addEventListener('change', () => applyMediaCategoryFilter(form), { signal: controller.signal });
        applyMediaCategoryFilter(form);
    });
    const selector = Object.values(GALLERY_IDS).map((id) => `ul#${id}`).join(', ');
    claimUnenhanced(root.querySelectorAll<HTMLElement>(selector)).forEach((list) => {
        let savedOrder: HTMLElement[] = [];
        let saving = false;
        const controller = new AbortController();

        const draggable = useDraggable(list, {
            draggable: `${SORTABLE_ITEM}:not([hidden])`,
            handle: DRAG_HANDLE,
            animation: 150,
            onStart: () => {
                savedOrder = sortableItems(list);
            },
            onUpdate: () => {
                const visibleOrder = sortableItems(list).filter((item) => !item.hidden);
                list.append(...replaceVisibleOrder(savedOrder, visibleOrder));
                return persistOrder(savedOrder);
            },
        });

        registerAdminFieldCleanup(list, () => {
            controller.abort();
            list.removeAttribute('aria-busy');
            draggable?.destroy();
        });

        /** Locks this gallery's reorder controls until its save and any rollback have finished. */
        async function persistOrder(previousOrder: HTMLElement[]): Promise<void> {
            saving = true;
            draggable.pause();
            list.setAttribute('aria-busy', 'true');
            updateMoveButtons(list);
            try {
                await saveOrder(list, previousOrder, controller.signal);
            } finally {
                if (!controller.signal.aborted) {
                    saving = false;
                    list.removeAttribute('aria-busy');
                    updateMoveButtons(list);
                    draggable.resume();
                }
            }
        }

        list.addEventListener('click', (event) => {
            const target = event.target as Element;
            const deleteLink = target.closest<HTMLElement>('[data-role="delete-media"]');
            const moveButton = target.closest<HTMLElement>('[data-role="move-media"]');
            const publicationToggle = target.closest<HTMLElement>('[data-role="publish-media"]');
            if (publicationToggle) {
                void togglePublication(list, publicationToggle);
            } else if (deleteLink) {
                event.preventDefault();
                void deleteItem(deleteLink, attachedMediaUrl(deleteLink.dataset.recordId ?? '', deleteLink.dataset.mediaId ?? '')).then(() => {
                    const form = list.closest('form');
                    if (form) {
                        applyMediaCategoryFilter(form);
                    }
                });
            } else if (moveButton && !saving) {
                const previousOrder = moveItem(list, moveButton);
                if (previousOrder) {
                    void persistOrder(previousOrder);
                }
            }
        }, { signal: controller.signal });
        updateMoveButtons(list);
    });
}
