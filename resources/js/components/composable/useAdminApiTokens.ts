import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { adminRequest } from '../../admin/admin-request';
import { notify, notifyError } from './useNotifier';

export type ApiToken = { id: number; name: string; created_at: string; last_used_at: string | null };
export type ApiTokensField = { ownerId: number | null; docsUrl?: string | null; urls: { index: string; store: string; destroyAll: string; destroy: string } };

/** The API tokens of one operator: list, generate, copy, revoke. Reloads when the owner changes. */
export function useAdminApiTokens(data: () => ApiTokensField, ownerId: () => number | string | undefined) {
    const { t } = useI18n();
    const tokens = ref<ApiToken[]>([]);
    const loaded = ref(false);
    const available = ref(true);
    const canCreate = ref(false);
    const processing = ref(false);
    const tokenName = ref('');
    /** Lives only in the component using it: gone once the form is reloaded or closed. */
    const plainTextToken = ref('');
    let disposed = false;
    onBeforeUnmount(() => { disposed = true; plainTextToken.value = ''; });

    const owner = computed(() => String(ownerId() ?? data().ownerId ?? ''));
    const url = (name: keyof ApiTokensField['urls']): string => data().urls[name].replace('__adminUser__', owner.value);

    /** A refused list means the signed-in operator may not see these tokens: the field disappears. */
    async function load(): Promise<void> {
        const result = await adminRequest<{ canCreate: boolean; tokens: ApiToken[] }>({ url: url('index'), notifyError: false });
        available.value = result.ok;
        canCreate.value = result.ok && !!result.data?.canCreate;
        tokens.value = result.ok ? result.data?.tokens ?? [] : [];
        loaded.value = result.ok;
    }

    async function generate(): Promise<void> {
        if (processing.value) { return; }
        processing.value = true;
        const result = await adminRequest<{ token: string }>({ url: url('store'), method: 'POST', data: { name: tokenName.value } });
        processing.value = false;
        if (!disposed && result.ok && result.data) {
            plainTextToken.value = result.data.token;
            tokenName.value = '';
            await load();
        }
    }

    async function copy(): Promise<void> {
        try {
            await navigator.clipboard.writeText(plainTextToken.value);
            notify(t('admin.api_tokens.copied'));
        } catch {
            notifyError(t('admin.message.copy_failed'));
        }
    }

    async function revoke(token: ApiToken): Promise<void> {
        const result = await adminRequest({
            url: url('destroy').replace('__token__', String(token.id)),
            method: 'DELETE',
            confirm: { title: '', text: t('admin.api_tokens.revoke_confirm', { name: token.name }), destructive: true },
        });
        if (result.ok) { await load(); }
    }

    async function revokeAll(): Promise<void> {
        const result = await adminRequest({
            url: url('destroyAll'),
            method: 'DELETE',
            confirm: { title: '', text: t('admin.api_tokens.revoke_all_confirm'), destructive: true },
        });
        if (result.ok) { await load(); }
    }

    watch(owner, (id) => {
        plainTextToken.value = '';
        loaded.value = false;
        if (id) { load(); }
    }, { immediate: true });

    return { tokens, loaded, available, canCreate, processing, tokenName, plainTextToken, owner, generate, copy, revoke, revokeAll };
}
