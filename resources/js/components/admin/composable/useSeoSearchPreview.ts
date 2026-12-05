import { computed, onMounted, onUnmounted, ref, watch, type Ref } from 'vue';
import { formFields } from '../../../admin/form-fields';

type RelationPreview = {
    field: string;
    marker: string;
    templates: Record<string, { urlTemplate: string; homeUrl: string }>;
    empty: Record<string, { urlTemplate: string; homeUrl: string }>;
    slugs: Record<string, Record<string, string | null>>;
};

export type SeoSearchPreviewProps = {
    siteName: string;
    slugMarker: string;
    textFields: Record<string, [string, string]>;
    locales: Record<string, { url: string; urlTemplate: string; homeUrl: string; permalink: { name: string; value: string; urlTemplate: string } | null; slug: { name: string; value: string }; fields: Record<string, { name: string; value: string | null }> }>;
    limits: { title: number; description: number };
};

/** Current unsaved SEO preview values; reading an iframe editor never synchronizes or changes its textarea. */
export function useSeoSearchPreview(preview: SeoSearchPreviewProps, locale: Ref<string>, root: Ref<HTMLElement | null>) {
    const current = ref({ title: '', description: '', hidden: false, url: '' });
    const activeLocale = computed(() => preview.locales[locale.value] ?? Object.values(preview.locales)[0]);
    let form: HTMLFormElement | null = null;
    const fields = formFields(() => form);
    let relations: RelationPreview[] = [];
    const events = ['input', 'change', 'admin-editor-input', 'admin-editor-ready'];

    function fieldValue(field: string): string | null {
        const spec = activeLocale.value.fields[field];
        if (!spec) return null;
        const value = fields.read(spec.name, true);
        return value === null ? spec.value : value;
    }

    /** The same nonempty SEO field/content field pairs supplied by public PageMeta. */
    function resolved(group: string): string | null {
        const [seo, content] = preview.textFields[group];
        const value = fieldValue(seo);
        return value !== null && value !== '' ? value : fieldValue(content);
    }

    function plainText(html: string): string {
        const element = document.createElement('template');
        element.innerHTML = html;
        return element.content.textContent ?? '';
    }

    /** The title as public PageMeta writes it: a `<br>` separates words, whitespace collapses. */
    function plainTitle(html: string): string {
        return plainText(html.replace(/<br\s*\/?>/gi, ' ')).replace(/\s+/g, ' ').trim();
    }

    function refresh(): void {
        const noIndex = activeLocale.value.fields.seo_no_index;
        const checkbox = noIndex && form?.querySelector<HTMLInputElement>(`input[type="checkbox"][name="${noIndex.name}"]`);
        const title = resolved('title') ?? resolved('name') ?? '';
        const urlSpec = activeLocale.value;
        const slug = form?.querySelector<HTMLInputElement>(`[name="${urlSpec.slug.name}"]`)?.value ?? urlSpec.slug.value;
        let urls = urlSpec;
        for (const relation of relations) {
            const value = form?.querySelector<HTMLInputElement | HTMLSelectElement>(`[name="${relation.field}"]`)?.value ?? '';
            const relationSlug = relation.slugs[value]?.[locale.value];
            const templates = relationSlug == null ? relation.empty[locale.value] : relation.templates[locale.value];
            urls = { ...urlSpec,
                urlTemplate: templates.urlTemplate.split(relation.marker).join(relationSlug ?? ''),
                homeUrl: templates.homeUrl.split(relation.marker).join(relationSlug ?? ''),
            };
        }
        let url = slug === 'home' ? urls.homeUrl : urls.urlTemplate.split(preview.slugMarker).join(slug);
        if (urlSpec.permalink) {
            const permalink = form?.querySelector<HTMLInputElement>(`[name="${urlSpec.permalink.name}"]`)?.value ?? urlSpec.permalink.value;
            if (permalink && permalink !== '0') url = urlSpec.permalink.urlTemplate.split(preview.slugMarker).join(permalink);
        } else if (urls === urlSpec && slug === urlSpec.slug.value) {
            url = urlSpec.url;
        }
        current.value = {
            url,
            title: plainTitle(title === '0' ? '' : title),
            description: plainText(resolved('description') ?? ''),
            hidden: checkbox ? checkbox.checked : noIndex?.value === '1',
        };
    }

    const shortText = (text: string, limit: number): string => {
        const characters = Array.from(text);
        return characters.length > limit ? characters.slice(0, Math.max(0, limit)).join('').trimEnd() + '…' : text;
    };
    const title = computed(() => shortText(current.value.title, preview.limits.title));
    const description = computed(() => shortText(current.value.description, preview.limits.description));
    const breadcrumb = computed(() => {
        const url = current.value.url;
        if (!url) return '';
        const parsed = new URL(url);
        let path = parsed.pathname;
        try { path = decodeURI(path); } catch { /* A literal percent in a saved permalink stays visible. */ }
        return parsed.host + path.split('/').filter(Boolean).map(part => ' › ' + part).join('');
    });
    watch(locale, refresh, { flush: 'post' });
    onMounted(() => {
        form = root.value?.closest('form') ?? null;
        relations = Array.from(form?.querySelectorAll<HTMLElement>('[data-seo-preview-field]') ?? [], element => ({
            ...JSON.parse(element.dataset.seoPreviewChoices!), field: element.dataset.seoPreviewField!,
        }));
        events.forEach(event => form?.addEventListener(event, refresh));
        refresh();
    });
    onUnmounted(() => events.forEach(event => form?.removeEventListener(event, refresh)));

    return { current, title, description, breadcrumb };
}
