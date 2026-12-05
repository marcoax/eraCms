type FieldValues = Map<string, string[]>;

export type UnsavedChangesTracker = {
    isDirty(): boolean;
    /** Takes the current values as the new reference, e.g. after a save that keeps the page. */
    markSaved(): void;
    stop(): void;
};

const IGNORED_INPUT_TYPES = new Set(['submit', 'button', 'reset', 'image']);

/**
 * The name and values one control would submit, or null when it submits nothing the record saves: unnamed or disabled
 * controls, those inside `[data-unsaved-ignore]` (e.g. the media category picked for the next upload) and
 * the ids FilePond keeps for files the server already stored.
 */
function controlValues(control: Element): { name: string; values: string[] } | null {
    if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement)) {
        return null;
    }
    if (!control.name || control.disabled || control.closest('[data-unsaved-ignore]')) {
        return null;
    }
    const { name } = control;
    if (control instanceof HTMLSelectElement) {
        return { name, values: Array.from(control.options).filter((option) => option.selected).map((option) => option.value) };
    }
    if (control instanceof HTMLTextAreaElement) {
        return { name, values: [control.value] };
    }
    if (IGNORED_INPUT_TYPES.has(control.type) || (control.type === 'hidden' && control.closest('.filepond--root'))) {
        return null;
    }
    if (control.type === 'checkbox' || control.type === 'radio') {
        return { name, values: control.checked ? [control.value] : [] };
    }
    if (control.type === 'file') {
        return { name, values: Array.from(control.files ?? [], (file) => `${file.name}:${file.size}:${file.lastModified}`) };
    }
    return { name, values: [control.value] };
}

/**
 * The values `form` would submit, by field name. Names inside `[data-unsaved-lazy]` belong to controls a
 * component loads after the page and whose rows the server already stores (e.g. product variants).
 */
function formFieldValues(form: HTMLFormElement): { values: FieldValues; lazyNames: Set<string> } {
    const values: FieldValues = new Map();
    const lazyNames = new Set<string>();
    Array.from(form.elements).forEach((control) => {
        const submitted = controlValues(control);
        if (submitted === null) {
            return;
        }
        const { name } = submitted;
        values.set(name, [...(values.get(name) ?? []), ...submitted.values]);
        if (control.closest('[data-unsaved-lazy]')) {
            lazyNames.add(name);
        }
    });
    return { values, lazyNames };
}

/** An empty value and a missing field submit the same nothing. */
function sameValues(first: string[] = [], second: string[] = []): boolean {
    const filled = (values: string[]): string[] => values.filter((value) => value !== '');
    return JSON.stringify(filled(first)) === JSON.stringify(filled(second));
}

/**
 * Compares the values of `form` with those it had when tracking started and reports every change of state
 * through `onChange`. Values set by code are caught too: controls that write a hidden field, a field added or
 * removed, or any `input`/`change` event a component dispatches. `beforeRead` lets controls that keep their
 * value elsewhere (TinyMCE) write it into the form first.
 */
function trackUnsavedChanges(form: HTMLFormElement, onChange: (dirty: boolean) => void, beforeRead?: () => void): UnsavedChangesTracker & { finishEditorInitialization(): void } {
    const pendingEditorNames = new Set(Array.from(form.querySelectorAll<HTMLTextAreaElement>('textarea.wysiwyg'), (control) => control.name));
    let reference: FieldValues = new Map();
    let dirty = false;
    let timer: number | undefined;
    const lazyReferenceNames = new Set<string>();
    const controller = new AbortController();

    function read(): ReturnType<typeof formFieldValues> {
        beforeRead?.();
        return formFieldValues(form);
    }

    /** Not a pure read: it also adopts lazily loaded fields into the reference and drops the ones that disappeared. */
    function isDirty(): boolean {
        const { values, lazyNames } = read();
        // A late field enters the reference as it loads; a late row that disappears was deleted on the server.
        lazyNames.forEach((name) => {
            if (!reference.has(name)) {
                reference.set(name, values.get(name) ?? []);
            }
            lazyReferenceNames.add(name);
        });
        lazyReferenceNames.forEach((name) => {
            if (!values.has(name)) {
                reference.delete(name);
                lazyReferenceNames.delete(name);
            }
        });
        return [...new Set([...reference.keys(), ...values.keys()])].some((name) =>
            !pendingEditorNames.has(name) && !sameValues(reference.get(name), values.get(name)));
    }

    function refresh(): void {
        timer = undefined;
        const nowDirty = isDirty();
        if (nowDirty !== dirty) {
            dirty = nowDirty;
            onChange(dirty);
        }
    }

    /** Read now for immediate navigation, and again after the event's handlers and Vue update. */
    function schedule(): void {
        window.clearTimeout(timer);
        refresh();
        timer = window.setTimeout(refresh, 0);
    }

    function markSaved(): void {
        const { values, lazyNames } = read();
        reference = values;
        lazyNames.forEach((name) => lazyReferenceNames.add(name));
        if (dirty) {
            dirty = false;
            onChange(false);
        }
    }

    markSaved();
    form.addEventListener('admin-editor-ready', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLTextAreaElement) || control.form !== form || !pendingEditorNames.delete(control.name)) {
            return;
        }
        // Normalize only this editor, before it accepts edits; other editors may still be loading.
        reference.set(control.name, read().values.get(control.name) ?? []);
        refresh();
    }, { signal: controller.signal });
    // An immediate server save updates only its field's reference, never other pending edits.
    form.addEventListener('admin-field-saved', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement) || !control.name || control.form !== form) {
            return;
        }
        reference.set(control.name, read().values.get(control.name) ?? []);
        refresh();
    }, { signal: controller.signal });
    ['input', 'change', 'click', 'keyup', 'admin-editor-input'].forEach((type) => document.addEventListener(type, schedule, { capture: true, signal: controller.signal }));
    const observer = new MutationObserver(schedule);
    observer.observe(form, { subtree: true, childList: true, attributes: true, attributeFilter: ['value', 'checked', 'selected', 'name', 'disabled'] });

    return {
        isDirty,
        markSaved,
        finishEditorInitialization: () => {
            // Failed editors keep their original textarea baseline, not any edits made while waiting.
            pendingEditorNames.clear();
            refresh();
        },
        stop: () => {
            controller.abort();
            observer.disconnect();
            window.clearTimeout(timer);
        },
    };
}

/**
 * Native navigation protection starts immediately; each editor normalizes its baseline on admin-editor-ready.
 * A normal POST leaves to save; prevented/AJAX submissions retain protection until markSaved is called.
 */
export async function protectEditForm(form: HTMLFormElement, ready: Promise<unknown> = Promise.resolve(), beforeRead?: () => void, signal?: AbortSignal): Promise<UnsavedChangesTracker> {
    const controller = new AbortController();
    let submitting = false;
    function warnBeforeUnload(event: BeforeUnloadEvent): void {
        if (submitting || !tracker.isDirty()) {
            return;
        }
        event.preventDefault();
        // Legacy browsers require returnValue as well as preventDefault for the native prompt.
        event.returnValue = '';
    }
    function updateProtection(dirty: boolean): void {
        if (dirty && !submitting) {
            window.addEventListener('beforeunload', warnBeforeUnload);
        } else {
            window.removeEventListener('beforeunload', warnBeforeUnload);
        }
    }
    const tracker = trackUnsavedChanges(form, updateProtection, beforeRead);
    const stop = (): void => {
        tracker.stop();
        controller.abort();
        window.removeEventListener('beforeunload', warnBeforeUnload);
    };
    // At window, after the form's own validation/AJAX handlers have had a chance to cancel the POST.
    window.addEventListener('submit', (event) => {
        if (event.target === form && !event.defaultPrevented) {
            submitting = true;
            updateProtection(false);
        }
    }, { signal: controller.signal });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            submitting = false;
            updateProtection(tracker.isDirty());
        }
    }, { signal: controller.signal });
    signal?.addEventListener('abort', stop, { once: true });
    if (signal?.aborted) {
        stop();
    }
    await ready.catch(() => undefined);
    if (!controller.signal.aborted) {
        tracker.finishEditorInitialization();
    }
    return { isDirty: tracker.isDirty, markSaved: tracker.markSaved, stop };
}
