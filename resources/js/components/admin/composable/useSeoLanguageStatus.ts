import { onMounted, onUnmounted, ref, type Ref } from 'vue';

export type SeoStatus = 'hidden' | 'complete' | 'incomplete' | 'missing';
export type SeoLocaleFields = { label: string; status: SeoStatus; title: string; description: string; noIndex: string };

/**
 * Live SEO language statuses: the server's initial status per locale, then recomputed from the
 * enclosing form's current controls with the rules of `SeoLanguageStatus::forRecord`.
 */
export function useSeoLanguageStatus(locales: Record<string, SeoLocaleFields>, root: Ref<HTMLElement | null>) {
    const statuses = ref<Record<string, SeoStatus>>(Object.fromEntries(Object.entries(locales).map(([code, fields]) => [code, fields.status])));
    let form: HTMLFormElement | null = null;

    /** Use current named controls, ignoring the hidden zero sent alongside a no-index checkbox. */
    function refreshStatuses(): void {
        for (const [code, fields] of Object.entries(locales)) {
            const title = form?.querySelector<HTMLInputElement | HTMLTextAreaElement>(`[name="${fields.title}"]`);
            const description = form?.querySelector<HTMLInputElement | HTMLTextAreaElement>(`[name="${fields.description}"]`);
            const noIndex = form?.querySelector<HTMLInputElement>(`input[type="checkbox"][name="${fields.noIndex}"]`);
            // Include NEL to match PHP's Unicode whitespace; JS \s already includes BOM.
            const hasTitle = /[^\s\u0085]/u.test(title?.value ?? '');
            const hasDescription = /[^\s\u0085]/u.test(description?.value ?? '');
            statuses.value[code] = noIndex?.checked ? 'hidden'
                : hasTitle && hasDescription ? 'complete'
                    : hasTitle || hasDescription ? 'incomplete' : 'missing';
        }
    }

    onMounted(() => {
        form = root.value?.closest('form') ?? null;
        form?.addEventListener('input', refreshStatuses);
        form?.addEventListener('change', refreshStatuses);
    });
    onUnmounted(() => {
        form?.removeEventListener('input', refreshStatuses);
        form?.removeEventListener('change', refreshStatuses);
    });

    return { statuses };
}
