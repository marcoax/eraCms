import { notify } from '../components/composable/useNotifier';
import { adminRequest, type AdminResult } from './admin-request';
import i18n from './i18n/i18n';

const { t } = i18n.global;

/** Writes one field of a row through the `data-url` the editable cell carries. */
function updateListField(url: string, field: string, value: string): Promise<AdminResult> {
    return adminRequest({ url, method: 'PATCH', data: { field, value } });
}

type InlineControl = HTMLInputElement | HTMLSelectElement;
type InlineState = { latest: number; latestRejected: boolean; confirmedBy: number; confirmed: string };

/** Per control: its newest request and the last value the server confirmed, which a rejection restores. */
const inlineStates = new WeakMap<InlineControl, InlineState>();
let inlineRequests = 0;

function inlineValue(control: InlineControl): string {
    return control instanceof HTMLInputElement && control.type === 'checkbox' ? (control.checked ? '1' : '0') : control.value;
}

/** The value the page was rendered with, before any edit: the server's. Read from the attributes, which edits never change. */
function renderedValue(control: InlineControl): string {
    if (control instanceof HTMLSelectElement) {
        const options = Array.from(control.options);
        return (options.find(option => option.hasAttribute('selected')) ?? options[0])?.value ?? '';
    }
    return control.type === 'checkbox' ? (control.hasAttribute('checked') ? '1' : '0') : control.defaultValue;
}

function showInlineValue(control: InlineControl, value: string): void {
    if (control instanceof HTMLInputElement && control.type === 'checkbox') {
        control.checked = value === '1';
    } else {
        control.value = value;
    }
}

/** Copies or deletes the section record once, then follows the server's filtered return URL. */
async function mutateRecord(link: HTMLElement, method: 'POST' | 'DELETE'): Promise<void> {
    if (link.dataset.pending === 'true' || !link.dataset.url) {
        return;
    }
    link.dataset.pending = 'true';
    try {
        const result = await adminRequest<{ redirect: string }>({
            url: link.dataset.url,
            method,
            ...(method === 'DELETE' ? { confirm: {
                title: t('admin.dialog.delete_item'),
                text: link.dataset.message || t('admin.dialog.confirm'),
                yes: t('admin.label.delete'),
                no: t('admin.label.cancel'),
                destructive: true,
            } } : {}),
        });
        if (result.ok && result.data?.redirect) {
            window.location.href = result.data.redirect;
        }
    } finally {
        delete link.dataset.pending;
    }
}

/** Blade tables (blocks tab, sidebar relations) delegate on document; Vue Blade extensions own scoped, abortable handlers instead. */
export function initListActions(signal?: AbortSignal, root: Document | HTMLElement = document): void {
    root.addEventListener('change', (event) => {
        const target = event.target;
        if (root === document && target instanceof Element && target.closest('[data-admin-list-vue]')) {
            return;
        }
        if (!(target instanceof HTMLInputElement || target instanceof HTMLSelectElement)) {
            return;
        }

        const url = target.dataset.url;
        const field = target.dataset.listName;
        if (!target.matches('[data-list-value]') || !url || !field) {
            return;
        }

        const value = inlineValue(target);
        const state = inlineStates.get(target) ?? { latest: 0, latestRejected: false, confirmedBy: 0, confirmed: renderedValue(target) };
        const request = ++inlineRequests;
        state.latest = request;
        state.latestRejected = false;
        inlineStates.set(target, state);
        // A rejection restores the last confirmed value, unless a newer edit of the same control has followed.
        void updateListField(url, field, value).then((result) => {
            if (result.ok) {
                if (request > state.confirmedBy) {
                    state.confirmedBy = request;
                    state.confirmed = value;
                    // A late confirmation must also update a control whose newer edit was rejected.
                    if (state.latestRejected) {
                        showInlineValue(target, state.confirmed);
                    }
                }
                notify(result.message || t('admin.message.data_updated'));
            } else if (request === state.latest) {
                state.latestRejected = true;
                showInlineValue(target, state.confirmed);
            }
        });
    }, { signal });

    root.addEventListener('click', (event) => {
        const target = event.target;
        if (root === document && target instanceof Element && target.closest('[data-admin-list-vue]')) {
            return;
        }
        if (!(target instanceof Element)) {
            return;
        }

        const boolean = target.closest<HTMLElement>('[data-list-boolean]');
        if (boolean && boolean.dataset.pending !== 'true') {
            const url = boolean.dataset.url ?? '';
            const field = boolean.dataset.listName ?? '';
            if (!url || !field) {
                return;
            }
            const wasOn = boolean.getAttribute('aria-checked') === 'true';
            // Optimistic: the switch moves at once and goes back if the save fails.
            boolean.setAttribute('aria-checked', String(!wasOn));
            boolean.dataset.pending = 'true';
            void updateListField(url, field, wasOn ? '0' : '1').then((result) => {
                if (result.ok) {
                    notify(result.message || t('admin.message.data_updated'));
                } else {
                    boolean.setAttribute('aria-checked', String(wasOn));
                }
                delete boolean.dataset.pending;
            });
            return;
        }

        const recordAction = target.closest<HTMLElement>('[data-role="delete-item"], [data-role="copy-item"]');
        if (recordAction) {
            event.preventDefault();
            void mutateRecord(recordAction, recordAction.dataset.role === 'delete-item' ? 'DELETE' : 'POST');
        }
    }, { signal });
}
