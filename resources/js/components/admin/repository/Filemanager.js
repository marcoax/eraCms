import { ref, watch, onBeforeUnmount } from 'vue';
import { notify, notifyError } from '../../composable/useNotifier';
import { adminRequest } from '../../../admin/admin-request';

/** Media Library display name: use the filename when its editorial title is empty. */
export function mediaDisplayName(media) {
    return media.title?.trim() || media.file_name;
}

/** Media Library meta line: extension, then size when the server sends it. */
export function mediaMeta(media) {
    return [media.file_ext, media.size].filter(Boolean).join(' · ');
}

/**
 * Loads the Media Library with the current/uploaded file first, preserving the active search.
 * Only the latest load applies: an overtaken response or error changes neither the grid,
 * the loading state nor the feedback, and a failed current load keeps the grid it had.
 */
export function useMediaLibrary(props, emit) {
    const items = ref([]);
    const loading = ref(true);
    const deleting = ref(false);
    let currentLoad = 0;
    onBeforeUnmount(() => { currentLoad++; });

    async function fetchData() {
        const load = ++currentLoad;
        const id = props.initialId;
        const url = urlAjaxHandlerCms + 'file-manager/grid' + (id ? '/' + id : '');
        const data = Object.fromEntries(Object.entries(props.params).filter(([, value]) => value !== ''));
        const result = await adminRequest({ url, data, notifyError: false });
        if (load !== currentLoad) return;
        if (result.ok) items.value = result.data;
        else notifyError(result.message);
        loading.value = false;
    }

    /** Removes a library file only after confirmation and server success; failures keep the current selection. */
    async function deleteItem(item, confirmation) {
        if (deleting.value || props.disabled) return;
        deleting.value = true;
        emit('busy', true);
        try {
            const result = await adminRequest({ url: urlAjaxHandlerCms + 'file-manager/delete/' + item.id, method: 'DELETE', confirm: confirmation });
            if (result.ok) {
                notify(result.message, 'success');
                if (props.selectedId == item.id) emit('select', null);
                items.value = items.value.filter(media => media.id != item.id);
            }
        } finally {
            deleting.value = false;
            emit('busy', false);
        }
    }

    watch(() => props.initialId, fetchData, { immediate: true });
    return { items, loading, deleting, fetchData, deleteItem };
}

/**
 * Loads only successful HTML metadata fragments; the common notifier reports load failures and the form owns save errors.
 * The form belongs to the current selection alone: a new selection drops the previous form at once, so it
 * cannot be saved meanwhile nor reappear if the new load fails; a deselection, an unmount or a newer
 * selection makes a pending response or error change nothing.
 */
export function useMediaMetadata(props, emit) {
    const isLoading = ref(false);
    const isSaving = ref(false);
    const formContent = ref('');
    const saveError = ref('');
    let currentLoad = 0;
    onBeforeUnmount(() => { currentLoad++; });

    watch(() => props.mediaId, async (id) => {
        const load = ++currentLoad;
        saveError.value = '';
        formContent.value = '';
        isLoading.value = !!id;
        if (!id) return;
        const result = await adminRequest({ url: urlAjaxHandlerCms + 'file-manager/edit/' + id, responseFormat: 'html', notifyError: false });
        if (load !== currentLoad) return;
        if (result.ok) formContent.value = result.data;
        else notifyError(result.message);
        isLoading.value = false;
    }, { immediate: true });

    async function saveMediaData(form) {
        if (isSaving.value || props.disabled) return;
        saveError.value = '';
        isSaving.value = true;
        emit('busy', true);
        try {
            const result = await adminRequest({ url: form.getAttribute('action'), method: 'POST', data: new FormData(form), notifyError: false });
            if (!result.ok) { saveError.value = result.message; return; }
            notify(result.message, 'success');
            emit('saved');
        } finally {
            isSaving.value = false;
            emit('busy', false);
        }
    }
    return { isLoading, isSaving, formContent, saveError, saveMediaData };
}
