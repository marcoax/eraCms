import { createApp } from 'vue';
import AdminMultiselect from '../components/admin/AdminMultiselect.vue';
import { ariaAttributes, claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';

function staticOptions(select: HTMLSelectElement): { value: string; label: string }[] {
    return Array.from(select.options)
        .filter((option) => option.value !== '')
        .map((option) => ({ value: option.value, label: option.text.trim() }))
        .sort((first, second) => first.label.localeCompare(second.label));
}

function initialValue(select: HTMLSelectElement): string | string[] | null {
    const selected = Array.from(select.options)
        .filter((option) => option.hasAttribute('selected') && option.value !== '')
        .map((option) => option.value);
    return select.multiple ? selected : (selected[0] ?? null);
}

/**
 * Replaces the Blade `selectize`, `selectizemulti` and `suggest-remote` selects with a Vue multiselect
 * that submits the same field names and values. A remote select carries only its selected option,
 * rendered by the server so the restored selection keeps its caption. Plain selects, and the nameless ones Vue renders
 * itself (e.g. `BaseSelect` in the modal form), are left alone.
 */
export function initMultiselectFields(root: ParentNode = document): void {
    claimUnenhanced(root.querySelectorAll<HTMLSelectElement>('select[name].selectize, select[name].selectizemulti, select[name].suggest-remote')).forEach((select) => {
        const isRemote = select.classList.contains('suggest-remote');
        const container = document.createElement('div');
        select.replaceWith(container);

        const app = createApp(AdminMultiselect, {
            id: select.id || undefined,
            attrs: ariaAttributes(select),
            name: select.name.replace(/\[\]$/, ''),
            multiple: select.multiple,
            options: staticOptions(select),
            initialValue: initialValue(select),
            placeholder: select.dataset.placeholder ?? select.querySelector('option[value=""]')?.textContent?.trim() ?? '',
            suggest: isRemote
                ? { url: select.dataset.url ?? '', section: select.dataset.section ?? '', field: select.dataset.field ?? '' }
                : null,
        });
        app.mount(container);
        registerAdminFieldCleanup(container, () => app.unmount());
    });
}
