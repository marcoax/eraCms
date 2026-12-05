type FormField = HTMLInputElement | HTMLTextAreaElement;
type TinyMceEditor = { getContent(): string; setContent(html: string): void; save(): void };

declare global {
    interface Window {
        tinymce?: { triggerSave?: () => void; get?: (id: string) => TinyMceEditor | null };
    }
}

/** Form-local text controls; live reads never synchronize the editor's backing textarea. */
export function formFields(form: () => HTMLFormElement | null) {
    function control(name: string, excludeHidden: boolean): FormField | null {
        return form()?.querySelector<FormField>(`[name="${name}"]${excludeHidden ? ':not([type="hidden"])' : ''}`) ?? null;
    }

    function editor(field: FormField): TinyMceEditor | null {
        return field.id ? window.tinymce?.get?.(field.id) ?? null : null;
    }

    function read(name: string, excludeHidden = false): string | null {
        const field = control(name, excludeHidden);
        return field ? editor(field)?.getContent() ?? field.value : null;
    }

    function write(name: string, value: string): boolean {
        const field = control(name, false);
        if (!field) return false;
        const liveEditor = editor(field);
        if (liveEditor) {
            // cms.js bridges SetContent to admin-editor-input; do not notify the same edit twice.
            liveEditor.setContent(value);
            liveEditor.save();
        } else {
            field.value = value;
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }
        return true;
    }

    /** Explicitly synchronize TinyMCE textareas, retaining the request flows' global triggerSave behavior. */
    function synchronize(): void {
        window.tinymce?.triggerSave?.();
    }

    return { read, write, synchronize };
}
