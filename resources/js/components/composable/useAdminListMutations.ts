import { computed, nextTick, onBeforeUnmount, ref, type Ref } from 'vue';
import type { AdminListCapability, AdminListCell } from '../../admin/admin-list-data';
import { adminRequest, confirmAdminAction } from '../../admin/admin-request';
import i18n from '../../admin/i18n/i18n';
import { useModalViewStore } from '../../admin/store/useModalViewStore';
import { notify, notifyError } from './useNotifier';
import type { useAdminList } from './useAdminList';

/** Mutations belong to the applied result; replacement and unmount invalidate their UI effects. */
export function useAdminListMutations(list: ReturnType<typeof useAdminList>, root: Ref<HTMLElement | null>) {
    const pending = ref(false);
    const modalStore = useModalViewStore();
    let disposed = false;
    let focusController: AbortController | null = null;
    onBeforeUnmount(() => { disposed = true; focusController?.abort(); });

    /** Track Tab's destination before inert takes effect; never reclaim focus from outside the list or navigation. */
    function preserveInlineFocus(editedId: string, tabbing: boolean): () => Promise<void> {
        const controller = new AbortController();
        focusController = controller;
        const appliedUrl = list.appliedUrl.value;
        const controls = 'input, select, button, a[href]';
        let locate: (() => HTMLElement | null) | null = null;
        let cancelled = false;
        function remember(element: Element | null): void {
            if (!(element instanceof HTMLElement) || element === document.body) { return; }
            if (!root.value?.contains(element)) { cancelled = true; return; }
            const cell = element.closest('td');
            const rowId = cell?.parentElement?.id;
            const cellPosition = cell ? Array.from(cell.parentElement?.children ?? []).indexOf(cell) + 1 : 0;
            const cellSelector = cell?.dataset.listColumn !== undefined
                ? `[data-list-column="${CSS.escape(cell.dataset.listColumn)}"]` : `td:nth-child(${cellPosition})`;
            const index = Array.from(cell?.querySelectorAll(controls) ?? []).indexOf(element);
            const selector = rowId ? `#${CSS.escape(rowId)} > ${cellSelector}` : null;
            const attribute = ['id', 'name', 'aria-label'].find(name => element.hasAttribute(name));
            const controlSelector = attribute ? `${element.tagName.toLowerCase()}[${attribute}="${CSS.escape(element.getAttribute(attribute)!)}"]` : null;
            locate = () => {
                if (element.isConnected) { return element; }
                if (selector) { return root.value?.querySelector(selector)?.querySelectorAll<HTMLElement>(controls)[index] ?? null; }
                return controlSelector ? root.value?.querySelector<HTMLElement>(controlSelector) ?? null : null;
            };
        }
        if (!tabbing) { remember(document.activeElement); }
        document.addEventListener('focusin', event => remember(event.target as Element), { capture: true, signal: controller.signal });
        document.addEventListener('pointerdown', event => {
            if (event.target instanceof Element && !root.value?.contains(event.target)) { cancelled = true; }
        }, { capture: true, signal: controller.signal });
        window.addEventListener('popstate', () => { cancelled = true; }, { signal: controller.signal });
        return async () => {
            await nextTick();
            controller.abort();
            focusController = null;
            if (disposed || cancelled || list.loading.value || list.appliedUrl.value !== appliedUrl
                || !root.value?.querySelector(`#${CSS.escape(`row_${editedId}`)}`)) { return; }
            const target = locate?.();
            if (target && !target.matches(':disabled') && document.activeElement !== target) { target.focus({ preventScroll: true }); }
        };
    }
    function current(revision: number): boolean {
        return !disposed && revision === list.revision.value;
    }
    function updateCell(id: string, column: string, value: AdminListCell & { kind: 'standard' }): void {
        if (!list.data.value) { return; }
        list.data.value = { ...list.data.value, rows: list.data.value.rows.map(row => row.id === id
            ? { ...row, cells: row.cells.map(cell => cell.column === column ? value : cell) } : row) };
    }
    async function save(id: string, cell: AdminListCell, value: string, tabbing = false): Promise<void> {
        if (pending.value || list.loading.value || cell.kind !== 'standard' || !cell.edit) { return; }
        const restoreFocus = preserveInlineFocus(id, tabbing);
        pending.value = true;
        const revision = list.revision.value;
        const boolean = typeof cell.value === 'boolean';
        if (boolean) { updateCell(id, cell.column, { ...cell, value: value === '1' }); }
        try {
            const result = await adminRequest({ ...cell.edit, data: { field: cell.edit.field, value } });
            if (!current(revision)) { return; }
            if (result.ok) {
                updateCell(id, cell.column, { ...cell, value: boolean ? value === '1' : value });
                notify(result.message || i18n.global.t('admin.message.data_updated'));
                if (!list.loading.value) { await list.refresh(); }
            } else {
                // A fresh copy of the confirmed cell resets the control's draft, so a rejected value never stays on screen.
                updateCell(id, cell.column, { ...cell });
            }
        } finally {
            pending.value = false;
            await restoreFocus();
        }
    }
    async function rowAction(id: string, action: AdminListCapability): Promise<void> {
        if (action.key === 'delete') { await remove([id]); return; }
        if (pending.value || list.loading.value || !['copy', 'resend-notification', 'edit-modal', 'copy-modal'].includes(action.key)) { return; }
        pending.value = true;
        const revision = list.revision.value;
        try {
            if (action.mode === 'modal') {
                await modalStore.openRecord(action.key === 'copy-modal' ? 'copy' : 'edit', id);
                return;
            }
            const result = await adminRequest<Record<string, string>>({ url: action.url, method: 'POST' });
            if (!current(revision) || !result.ok) { return; }
            if (action.key === 'copy') {
                if (result.data?.redirect) { window.location.href = result.data.redirect; }
                return;
            }
            const row = list.data.value?.rows.find(row => row.id === id);
            for (const cell of row?.cells ?? []) {
                if (cell.kind === 'standard' && typeof result.data?.[cell.column] === 'string') {
                    updateCell(id, cell.column, { ...cell, value: result.data[cell.column] });
                }
            }
            notify(result.message);
        } finally { pending.value = false; }
    }
    const selectableRows = computed(() => list.data.value?.selectable
        ? list.data.value.rows.filter(row => row.actions.some(action => action.key === 'delete')) : []);
    function select(id: string): void {
        if (pending.value || list.loading.value || !selectableRows.value.some(row => row.id === id)) { return; }
        list.selected.value = list.selected.value.includes(id) ? list.selected.value.filter(selected => selected !== id) : [...list.selected.value, id];
    }
    function selectAll(): void {
        if (pending.value || list.loading.value) { return; }
        list.selected.value = list.selected.value.length === selectableRows.value.length ? [] : selectableRows.value.map(row => row.id);
    }
    async function remove(ids = list.selected.value, bulk = false): Promise<void> {
        if (pending.value || list.loading.value || !list.data.value || (bulk && !list.data.value.selectable)) { return; }
        const rows = list.data.value.rows.filter(row => ids.includes(row.id) && row.actions.some(action => action.key === 'delete' && action.mutation));
        if (!rows.length) { return; }
        pending.value = true;
        const revision = list.revision.value;
        const { t } = i18n.global;
        try {
            const confirmed = await confirmAdminAction({
                title: t(bulk ? 'admin.dialog.delete_items' : 'admin.dialog.delete_item'),
                text: bulk ? t('admin.dialog.delete_items_count', { count: rows.length }) : (rows[0].deleteMessage || t('admin.list.record_action', { action: t('admin.label.delete'), record: rows[0].label })),
                yes: t('admin.label.delete'), no: t('admin.label.cancel'), destructive: true,
            });
            if (!confirmed || list.loading.value || !current(revision)) { return; }
            const results = await Promise.all(rows.map(row => adminRequest({ ...row.actions.find(action => action.key === 'delete')!.mutation!, notifyError: false })));
            if (!current(revision)) { return; }
            const deletedIds = rows.filter((_, index) => results[index].ok).map(row => row.id);
            const failed = rows.length - deletedIds.length;
            list.data.value = { ...list.data.value!, rows: list.data.value!.rows.filter(row => !deletedIds.includes(row.id)) };
            list.selected.value = list.selected.value.filter(id => !deletedIds.includes(id));
            if (failed) {
                notifyError(bulk ? t('admin.dialog.deleted_partially', { deleted: deletedIds.length, failed }) : results[0].message);
            } else { notify(t('admin.dialog.deleted_items', { count: deletedIds.length })); }
            if (deletedIds.length && !list.loading.value) { await list.refresh(); }
        } finally { pending.value = false; }
    }
    function removeSelected(): Promise<void> {
        return remove(list.selected.value, true);
    }
    return { pending, save, rowAction, select, selectAll, removeSelected };
}
