/** The keys of a field spec that limit the records a field shows on; see AdminForm::rendersField(). */
export interface RecordLimitedField {
    saved_record_only?: boolean;
    record_ids_only?: Array<number | string> | null;
}

/** The keys of a field spec that place a field in a tab of the modal. */
export interface TabbedField extends RecordLimitedField {
    section?: string;
    context?: string;
}

/**
 * Whether a field shows on the record with this id (none for an unsaved one): a `saved_record_only`
 * field needs a saved record, a `record_ids_only` field one of the listed ids. The server applies
 * the same rule to the edit form (AdminForm::rendersField()).
 */
export function showsOnRecord(field: RecordLimitedField | null | undefined, recordId: number | string | null | undefined): boolean {
    if (field?.saved_record_only && !recordId) {
        return false;
    }

    return field?.record_ids_only == null || field.record_ids_only.some((id) => String(id) === String(recordId));
}

/**
 * The fields the modal draws in a tab ('content', 'seo' or the context of a configured tab) on the record:
 * the seo tab holds the fields of the seo section, a configured tab those of its context, the content tab
 * the others, a field whose context names no tab of the section included; a field of another section, or
 * that does not show on the record (showsOnRecord), is in no tab. A configured tab shows only when it holds one.
 */
export function fieldsOfTab<Field extends TabbedField>(
    config: Record<string, Field | null | undefined>,
    tabContexts: string[],
    tab: string,
    recordId: number | string | null | undefined,
): Record<string, Field | null | undefined> {
    const tabOf = (field: Field | null | undefined): string | null => {
        if (field?.section === 'seo') return 'seo';
        if (field?.section) return null;
        return field?.context && tabContexts.includes(field.context) ? field.context : 'content';
    };

    return Object.fromEntries(
        Object.entries(config).filter(([, field]) => tabOf(field) === tab && showsOnRecord(field, recordId)),
    );
}
