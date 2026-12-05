import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { adminRequest } from '../../admin/admin-request';
import type { AdminListData } from '../../admin/admin-list-data';
import i18n from '../../admin/i18n/i18n';

/** Owns applied list navigation; drafts stay in the search form until a successful response replaces it. */
export function useAdminList(dataUrl: string) {
    const data = shallowRef<AdminListData | null>(null);
    const loading = ref(true);
    const error = ref('');
    const refreshFailed = ref(false);
    const appliedUrl = ref(window.location.href);
    const revision = ref(0);
    const selected = ref<string[]>([]);
    let requestSequence = 0;
    let disposed = false;
    let appliedPosition = window.history.state?.adminListPosition ?? 0;
    let restoringHistory = false;
    let navigation: Promise<void> | null = null;

    async function load(url: string, mode: 'initial' | 'push' | 'pop' | 'refresh', position = appliedPosition): Promise<void> {
        const sequence = ++requestSequence;
        loading.value = true;
        error.value = '';
        refreshFailed.value = false;
        const endpoint = new URL(dataUrl, window.location.href);
        if (mode !== 'initial') { endpoint.search = new URL(url).search; }
        try {
            let result = await adminRequest<AdminListData>({ url: mode === 'initial' ? dataUrl : endpoint.href, notifyError: false });
            if (disposed || sequence !== requestSequence) { return; }
            if (result.ok && result.data?.pagination && result.data.pagination.total > 0 && result.data.pagination.currentPage > result.data.pagination.lastPage) {
                const corrected = new URL(url);
                corrected.searchParams.set('page', String(result.data.pagination.lastPage));
                url = corrected.href;
                endpoint.search = corrected.search;
                result = await adminRequest<AdminListData>({ url: endpoint.href, notifyError: false });
            }
            if (disposed || sequence !== requestSequence) { return; }
            const payload = result.data;
            if (!result.ok || !payload?.section || !payload.search || !Array.isArray(payload.search.fields)
                || !Array.isArray(payload.columns) || !Array.isArray(payload.rows) || !payload.pagination) {
                refreshFailed.value = mode === 'refresh';
                error.value = mode === 'refresh' ? i18n.global.t('admin.list.refresh_failed') : (result.message || i18n.global.t('admin.message.request_failed'));
                if (mode === 'pop' && position !== appliedPosition) {
                    restoringHistory = true;
                    window.history.go(appliedPosition - position);
                }
                return;
            }
            if (payload.pagination.total === 0) {
                const emptyUrl = new URL(url);
                emptyUrl.searchParams.delete('page');
                url = emptyUrl.href;
                payload.pagination = { ...payload.pagination, currentPage: 1, lastPage: 1, from: null, to: null };
            }
            if (mode === 'push') {
                position = appliedPosition + 1;
                window.history.pushState({ ...window.history.state, adminListPosition: position }, '', url);
            }
            if (mode !== 'push' && url !== window.location.href) {
                window.history.replaceState({ ...window.history.state, adminListPosition: position }, '', url);
            }
            selected.value = mode === 'refresh' && payload.selectable
                ? selected.value.filter(id => payload.rows.some(row => row.id === id && row.actions.some(action => action.key === 'delete'))) : [];
            data.value = payload;
            appliedUrl.value = url;
            appliedPosition = position;
            revision.value++;
        } finally {
            if (!disposed && sequence === requestSequence) { loading.value = false; }
        }
    }

    function navigate(url: string): void {
        if (!loading.value) { navigation = load(url, 'push'); }
    }
    function search(query: URLSearchParams): void {
        const url = new URL(appliedUrl.value);
        url.search = query.toString();
        navigate(url.href);
    }
    function onPopState(event: PopStateEvent): void {
        if (restoringHistory && window.location.href === appliedUrl.value) {
            restoringHistory = false;
            return;
        }
        restoringHistory = false;
        navigation = load(window.location.href, 'pop', event.state?.adminListPosition ?? 0);
    }
    onMounted(() => {
        window.history.replaceState({ ...window.history.state, adminListPosition: appliedPosition }, '', window.location.href);
        window.addEventListener('popstate', onPopState);
        navigation = load(appliedUrl.value, 'initial');
    });
    onBeforeUnmount(() => {
        disposed = true;
        requestSequence++;
        window.removeEventListener('popstate', onPopState);
    });
    async function refresh(): Promise<void> {
        // A modal save must not replace a newer browser navigation with the old applied URL.
        if (loading.value) {
            let waiting: Promise<void> | null;
            do {
                waiting = navigation;
                await waiting;
            } while (!disposed && waiting !== navigation);
        }
        if (!disposed) { await load(appliedUrl.value, 'refresh'); }
    }
    return { data, loading, error, refreshFailed, appliedUrl, revision, selected, navigate, search, refresh };
}
