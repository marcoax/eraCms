import { notifyConfirm, notifyError } from '../components/composable/useNotifier';
import i18n from './i18n/i18n';

const { t } = i18n.global;

/** `text` is shown as plain text in place of `html`; `destructive` styles the confirm button as a danger. */
export type AdminConfirmation = { title: string; html?: string; text?: string; yes?: string; no?: string; destructive?: boolean };

export type AdminAction = {
    url: string;
    method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
    /** Query string for a GET; JSON body unless it is already `FormData` or `URLSearchParams`. */
    data?: Record<string, unknown> | FormData | URLSearchParams;
    /** Existing actions use envelopes; suggest/editor return JSON, galleries return HTML fragments. */
    responseFormat?: 'envelope' | 'json' | 'html';
    /** Asks the operator first; a declined confirmation sends nothing. */
    confirm?: AdminConfirmation;
    /** `false` when the caller shows the error itself. */
    notifyError?: boolean;
    /** Uses the upload transport when the caller needs byte-level progress. */
    onUploadProgress?: (event: ProgressEvent) => void;
};

/** `errors` carries the per-field messages of a rejected validation, keyed by field name. */
export type AdminResult<T = unknown> = { ok: boolean; message: string; data: T | null; id?: string | number; errors?: Record<string, string[]> };

type Envelope = { status?: string; msg?: string; message?: string; errors?: Record<string, string[]>; data?: unknown; id?: string | number };
type AdminResponse = Pick<Response, 'ok' | 'text' | 'redirected' | 'headers'>;

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function errorMessage(envelope: Envelope | null): string {
    const messages = Object.values(envelope?.errors ?? {}).flat();
    return messages.length ? messages.join(' ') : (envelope?.msg || envelope?.message || t('admin.message.request_failed'));
}

/** Only an object with the envelope's expected metadata can supply messages and field errors. */
function readEnvelope(payload: unknown): Envelope | null {
    if (payload === null || typeof payload !== 'object' || Array.isArray(payload)) {
        return null;
    }
    const envelope = payload as Envelope;
    if ([envelope.status, envelope.msg, envelope.message].some(value => value !== undefined && typeof value !== 'string')) {
        return null;
    }
    if (envelope.errors !== undefined && (envelope.errors === null || typeof envelope.errors !== 'object' || Array.isArray(envelope.errors)
        || Object.values(envelope.errors).some(messages => !Array.isArray(messages) || messages.some(message => typeof message !== 'string')))) {
        return null;
    }
    return envelope;
}

/** Rejects redirected pages and full HTML documents before a caller can apply a fragment. */
async function readResult<T>(response: AdminResponse, format: AdminAction['responseFormat']): Promise<AdminResult<T> | null> {
    if (response.redirected) {
        return null;
    }
    const text = await response.text();
    if (response.ok && format === 'html') {
        if (response.headers.get('Content-Type')?.split(';')[0].trim().toLowerCase() !== 'text/html'
            || /<!doctype\b|<\/?(?:html|head|body)\b/i.test(text)) {
            return null;
        }
        return { ok: true, message: '', data: text as T };
    }

    const payload: unknown = text ? JSON.parse(text) : (format === 'envelope' ? {} : null);
    if (response.ok && format === 'json') {
        return payload !== null && typeof payload === 'object' ? { ok: true, message: '', data: payload as T } : null;
    }
    const envelope = readEnvelope(payload);
    if (!envelope) {
        return null;
    }
    const ok = response.ok && (envelope.status === undefined || envelope.status.toUpperCase() === 'OK');
    return {
        ok,
        message: ok ? (envelope.msg || envelope.message || '') : errorMessage(envelope),
        data: ok ? (envelope.data ?? null) as T | null : null,
        ...(ok && envelope.id !== undefined ? { id: envelope.id } : {}),
        ...(!ok && envelope.errors ? { errors: envelope.errors } : {}),
    };
}

/** Optional parameters left `undefined` or `null` are omitted rather than sent as the strings "undefined" / "null". */
function queryString(data: AdminAction['data']): string {
    if (data === undefined || data instanceof URLSearchParams) {
        return data?.toString() ?? '';
    }
    const entries = data instanceof FormData ? Array.from(data.entries()) : Object.entries(data);
    const providedEntries = entries.filter(([, value]) => value !== undefined && value !== null);
    return new URLSearchParams(providedEntries.map(([name, value]) => [name, String(value)])).toString();
}

async function send(action: AdminAction): Promise<AdminResponse> {
    const method = action.method ?? 'GET';
    const headers: Record<string, string> = {
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    };
    let url = action.url;
    let body: string | FormData | URLSearchParams | undefined;

    if (method === 'GET') {
        const query = queryString(action.data);
        url += query ? `${url.includes('?') ? '&' : '?'}${query}` : '';
    } else if (action.data instanceof FormData || action.data instanceof URLSearchParams) {
        body = action.data;
    } else if (action.data) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(action.data);
    }

    if (action.onUploadProgress && method !== 'GET') {
        const { onUploadProgress } = action;
        return new Promise((resolve, reject) => {
            const request = new XMLHttpRequest();
            request.upload.onprogress = onUploadProgress;
            request.open(method, url);
            if (body instanceof URLSearchParams) {
                headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
            }
            Object.entries(headers).forEach(([name, value]) => request.setRequestHeader(name, value));
            request.onload = () => resolve({
                ok: request.status >= 200 && request.status < 300,
                redirected: !!request.responseURL && new URL(request.responseURL, document.baseURI).href !== new URL(url, document.baseURI).href,
                headers: new Headers({ 'Content-Type': request.getResponseHeader('Content-Type') ?? '' }),
                text: async () => request.responseText,
            });
            request.onerror = request.ontimeout = request.onabort = () => reject(new TypeError('Upload failed'));
            request.send(body instanceof URLSearchParams ? body.toString() : body);
        });
    }
    return fetch(url, { method, headers, body, credentials: 'same-origin', cache: 'no-store', redirect: 'error' });
}

/** Asks the operator through the notifier; resolves `true` when they accept. */
export async function confirmAdminAction(confirmation: AdminConfirmation): Promise<boolean> {
    const {
        title, html = `<h3>${t('admin.dialog.confirm')}</h3>`, text = '', yes = t('admin.label.btn_yes'), no = t('admin.label.btn_no'), destructive = false,
    } = confirmation;
    const answer = await notifyConfirm(title, html, yes, no, { text, destructive });
    return answer.isConfirmed;
}

/**
 * Runs an admin AJAX action: envelopes by default, or explicit JSON/HTML payloads in `data`.
 * HTTP, network, parsing and `status: KO` failures resolve with `ok: false` and one notification,
 * unless the caller opts out. Unexpected redirects and full pages are never successful fragments.
 */
export async function adminRequest<T = unknown>(action: AdminAction): Promise<AdminResult<T>> {
    if (action.confirm && !(await confirmAdminAction(action.confirm))) {
        return { ok: false, message: '', data: null };
    }

    let result: AdminResult<T> | null = null;
    try {
        result = await readResult<T>(await send(action), action.responseFormat ?? 'envelope');
    } catch {
        result = null;
    }
    result ??= { ok: false, message: t('admin.message.request_failed'), data: null };
    if (!result.ok && action.notifyError !== false) {
        notifyError(result.message);
    }
    return result;
}
