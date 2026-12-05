import { computed, onMounted, onUnmounted, ref, watch, type Ref } from 'vue';
import { formFields } from '../../../admin/form-fields';
import { adminRequest } from '../../../admin/admin-request';
import { adminServerPath } from '../../../admin/admin-globals';
import i18n from '../../../admin/i18n/i18n';

export type SeoSuggestionOption = { title: string; description: string };

export type SeoGuidelinesSettings = {
    markdown: string;
    defaultTone: string;
    unfilled: boolean;
    canEdit: boolean;
    maxBytes: number;
    tones: Record<string, string>;
};

/** Per locale, the form field names of the sources and of the SEO fields. */
export type SeoSuggestionPanelProps = {
    section: string;
    recordId: string | null;
    fields: Record<string, { sources: Record<string, string>; seoTitle: string; seoDescription: string }>;
    titleMaxLength: number;
    descriptionMaxLength: number;
    /** The most options to avoid the server accepts on Regenerate. */
    maxAvoidedOptions: number;
    placeholderLocales: string[];
    guidelines: SeoGuidelinesSettings;
};

type SeoProgress = { complete: number; total: number; nextUrl: string | null };

type SeoSuggestionAnswer = { verdict: 'ok' | 'insufficient'; reason: string; options: SeoSuggestionOption[] };
type SeoSuggestionShown = SeoSuggestionAnswer & { locale: string; snapshot: string };

const OPTION_COUNT = 3;

/** Only an `ok` with three filled pairs, or an `insufficient` with its reason, is usable. */
function readAnswer(data: unknown): SeoSuggestionAnswer | null {
    const answer = data as Partial<SeoSuggestionAnswer> | null;
    if (answer?.verdict === 'insufficient' && typeof answer.reason === 'string' && answer.reason.trim()) {
        return { verdict: 'insufficient', reason: answer.reason, options: [] };
    }
    const options = Array.isArray(answer?.options) ? answer.options : [];
    const filled = options.filter(option => typeof option?.title === 'string' && option.title.trim()
        && typeof option?.description === 'string' && option.description.trim());
    if (answer?.verdict !== 'ok' || options.length !== OPTION_COUNT || filled.length !== OPTION_COUNT) {
        return null;
    }
    return { verdict: 'ok', reason: '', options: filled.map(({ title, description }) => ({ title, description })) };
}

/**
 * The SEO Suggestions of the locale selected in the SEO section: sends the current, unsaved
 * source values of the form, keeps the latest options shown to avoid them on Regenerate, and
 * applies an option to the locale's SEO fields only until its sources or the locale change:
 * a change makes the shown options obsolete until the next generation, even if reverted.
 */
export function useSeoSuggestion(panel: SeoSuggestionPanelProps, locale: Ref<string>, root: Ref<HTMLElement | null>) {
    const progress = ref<SeoProgress | null>(null);
    const progressPending = ref(false);
    const progressMessage = ref('');
    let progressRevision = 0;
    const tone = ref(panel.guidelines.defaultTone);
    const pending = ref(false);
    const message = ref('');
    const shown = ref<SeoSuggestionShown | null>(null);
    const isObsolete = ref(false);
    const avoid = ref<SeoSuggestionOption[]>([]);
    const snapshot = ref('');
    const current = ref<SeoSuggestionOption>({ title: '', description: '' });
    let contentRevision = 0;
    let form: HTMLFormElement | null = null;

    const fieldsOf = (code: string) => panel.fields[code];
    const fields = formFields(() => root.value?.closest('form') ?? null);

    function readSources(): Record<string, string> {
        fields.synchronize();
        return Object.fromEntries(Object.entries(fieldsOf(locale.value)?.sources ?? {})
            .map(([source, name]) => [source, fields.read(name) ?? '']));
    }

    /** Rereads the form: the sources to send, and the SEO values to compare with; changed sources make the shown options obsolete. */
    function refresh(): Record<string, string> {
        const sources = readSources();
        snapshot.value = JSON.stringify({ locale: locale.value, sources });
        if (shown.value && shown.value.snapshot !== snapshot.value) {
            isObsolete.value = true;
        }
        const names = fieldsOf(locale.value);
        current.value = { title: fields.read(names?.seoTitle ?? '') ?? '', description: fields.read(names?.seoDescription ?? '') ?? '' };
        return sources;
    }

    function invalidateSuggestions(): void {
        contentRevision++;
        isObsolete.value = true;
    }

    function onSourceChange(event: Event): void {
        const target = event.target;
        if ((target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement)
            && Object.values(fieldsOf(locale.value)?.sources ?? {}).includes(target.name)) {
            invalidateSuggestions();
        }
    }

    onMounted(() => {
        form = root.value?.closest('form') ?? null;
        form?.addEventListener('input', onSourceChange);
        form?.addEventListener('change', onSourceChange);
        form?.addEventListener('admin-editor-input', onSourceChange);
    });
    onUnmounted(() => {
        form?.removeEventListener('input', onSourceChange);
        form?.removeEventListener('change', onSourceChange);
        form?.removeEventListener('admin-editor-input', onSourceChange);
    });

    watch([locale, tone], invalidateSuggestions, { flush: 'sync' });
    watch(locale, () => {
        progressRevision++;
        progress.value = null;
        progressPending.value = false;
        progressMessage.value = '';
    }, { flush: 'sync' });

    /** Saved section progress, never the unsaved values currently shown in the form. */
    async function refreshProgress(): Promise<void> {
        const revision = ++progressRevision;
        progress.value = null;
        progressPending.value = true;
        progressMessage.value = '';
        const ordering = new URLSearchParams();
        for (const [key, value] of new URLSearchParams(window.location.search)) {
            if (/^order(By|Type)(\[\d*\])?$/.test(key)) {
                ordering.append(key, value);
            }
        }
        const result = await adminRequest<SeoProgress>({
            url: `${adminServerPath()}/api/services/seo-next-to-fix?${ordering}`,
            data: { section: panel.section, locale: locale.value, ...(panel.recordId ? { recordId: panel.recordId } : {}) },
            notifyError: false,
        });
        if (revision !== progressRevision) {
            return;
        }
        progressPending.value = false;
        progress.value = result.ok ? result.data : null;
        progressMessage.value = progress.value ? '' : (result.message || i18n.global.t('admin.message.request_failed'));
    }

    const isApplicable = computed(() => shown.value !== null && !isObsolete.value);

    async function generate(): Promise<void> {
        if (pending.value) {
            return;
        }
        const sources = refresh();
        const requested = { locale: locale.value, snapshot: snapshot.value };
        const requestedRevision = contentRevision;
        if (shown.value?.locale !== requested.locale) {
            avoid.value = [];
        }
        pending.value = true;
        message.value = '';
        const result = await adminRequest<unknown>({
            url: `${adminServerPath()}/api/services/seo-suggestion`,
            method: 'POST',
            data: { section: panel.section, locale: requested.locale, tone: tone.value, sources, avoid: avoid.value },
            notifyError: false,
        });
        pending.value = false;
        const answer = result.ok ? readAnswer(result.data) : null;
        if (!answer) {
            shown.value = null;
            message.value = result.ok ? i18n.global.t('admin.seo_suggestion.unusable') : result.message;
            return;
        }
        shown.value = { ...answer, ...requested };
        isObsolete.value = requestedRevision !== contentRevision;
        avoid.value = [...avoid.value, ...answer.options].slice(-panel.maxAvoidedOptions);
        refresh();
    }

    /** Fills the locale's SEO fields; false, and nothing written, when the option is obsolete. */
    function apply(option: SeoSuggestionOption): boolean {
        refresh();
        if (!isApplicable.value) {
            return false;
        }
        const names = fieldsOf(locale.value);
        fields.write(names.seoTitle, option.title);
        fields.write(names.seoDescription, option.description);
        return true;
    }

    return { progress, progressPending, progressMessage, refreshProgress, tone, pending, message, shown, current, isApplicable, refresh, generate, apply, invalidateSuggestions };
}
