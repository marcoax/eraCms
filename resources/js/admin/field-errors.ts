import { labelledControl } from './field-labels';

/**
 * Brings a field into view below the sticky header and focuses it, first opening the
 * tabs that hold it, outermost first: the edit tab, then the language of a translated
 * field. The panel of an inactive tab is hidden, and the field with it.
 * `anchor` is what to scroll to when it is not the field itself, such as its error message.
 */
export function revealField(field: HTMLElement, anchor: HTMLElement = field, opened: HTMLElement[] = []): void {
    let panel: HTMLElement | null = null;
    for (let candidate = anchor.closest<HTMLElement>('[role="tabpanel"][data-state="inactive"]'); candidate; candidate = candidate.parentElement?.closest<HTMLElement>('[role="tabpanel"][data-state="inactive"]') ?? null) {
        panel = candidate;
    }
    // The panel names its tab from the first render; the tab's `aria-controls` arrives a tick later.
    const tab = panel && !opened.includes(panel) ? document.getElementById(panel.getAttribute('aria-labelledby') ?? '') : null;
    const show = () => {
        const headerHeight = document.querySelector('header')?.getBoundingClientRect().height ?? 0;
        window.scrollTo({ top: Math.max(0, window.scrollY + anchor.getBoundingClientRect().top - headerHeight - 30) });
        field.focus({ preventScroll: true });
    };
    if (!tab || !panel) {
        show();
        return;
    }

    // A tab is selected when it takes focus; its panel shows once Vue has re-rendered.
    tab.focus();
    window.setTimeout(() => revealField(field, anchor, [...opened, panel]));
}

/**
 * Writes the validation errors the server sent back in `data-field-errors` under
 * their fields, and brings the first of them into view.
 */
export function showFieldErrors(form: HTMLFormElement): void {
    const errors = JSON.parse(form.dataset.fieldErrors || '{}') as Record<string, string[]>;
    const shown = Object.entries(errors).flatMap(([key, messages]) => {
        const posted = fieldNamed(form, key);
        if (!posted) {
            return [];
        }
        const field = shownControl(posted);

        const message = document.createElement('p');
        message.id = `${key}-error`;
        message.className = 'mt-1 text-[13px] text-destructive';
        message.textContent = messages[0];
        const cell = field.closest('.cssRow > *');
        if (cell) {
            cell.append(message);
        } else {
            field.after(message);
        }
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), message.id].filter(Boolean).join(' '));

        return [{ field, message }];
    });

    const first = shown.sort((a, b) => (a.field.compareDocumentPosition(b.field) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1))[0];
    if (first) {
        revealField(first.field, first.message);
    }
}

/**
 * The control the editor works with: a script that replaces a field, such as the multiselect, often posts
 * through a hidden input and leaves the field label naming its own control.
 */
function shownControl(field: HTMLElement): HTMLElement {
    if (!(field instanceof HTMLInputElement && field.type === 'hidden')) {
        return field;
    }
    const label = field.closest('.cssRow')?.querySelector<HTMLLabelElement>('label[id]');
    return (label && labelledControl(label)) || field;
}

/** The field posting `key`; an array error such as `tags.0` belongs to `tags[]`. */
function fieldNamed(form: HTMLFormElement, key: string): HTMLElement | null {
    const names = [key, `${key.split('.')[0]}[]`];

    return Array.from(form.elements).find((element): element is HTMLElement => names.includes(element.getAttribute('name') ?? '')) ?? null;
}
