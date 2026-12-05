const focusable = 'input:not([type="hidden"]):not([disabled]), select, textarea, button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])';

/** The name a label gives its field: its text without what assistive technologies skip, such as the required asterisk. */
export function labelText(label: HTMLElement): string {
    const copy = label.cloneNode(true) as HTMLElement;
    copy.querySelectorAll('[aria-hidden="true"]').forEach((hidden) => hidden.remove());
    return copy.textContent?.replace(/\s+/g, ' ').trim() ?? '';
}

/**
 * The control a field label names: the one it points at or, for a field made of several controls or replaced
 * by script, the first control of the element it names through `aria-labelledby`.
 */
export function labelledControl(label: HTMLLabelElement): HTMLElement | null {
    if (label.control) {
        return label.control;
    }
    const named = document.querySelector<HTMLElement>(`[aria-labelledby~="${CSS.escape(label.id)}"]`);
    return named?.matches(focusable) ? named : named?.querySelector<HTMLElement>(focusable) ?? null;
}

/** Clicking a label without a control of its own focuses the control it names; the browser handles the others. */
export function initFieldLabels(signal?: AbortSignal): void {
    document.addEventListener('click', (event) => {
        const label = (event.target as Element | null)?.closest('label[id]');
        if (!(label instanceof HTMLLabelElement) || label.control) {
            return;
        }
        labelledControl(label)?.focus();
    }, { signal });
}
