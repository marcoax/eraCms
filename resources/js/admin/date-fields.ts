import flatpickr from 'flatpickr';
import type { Options } from 'flatpickr/dist/types/options';
import 'flatpickr/dist/flatpickr.css';
import { claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';

/**
 * `allowInput` keeps the input editable: flatpickr otherwise marks it readonly, which empties it only
 * through the picker and drops it from the browser's `required` validation.
 */
const baseOptions: Options = { allowInput: true, time_24hr: true };

/**
 * Attaches flatpickr to the Blade date, date-time and time inputs, keeping their names and initial values.
 * Formats and hour limits come from the value object as `data-config`. The nameless inputs Vue
 * renders itself (e.g. `BaseDate` in the modal form) are left alone.
 */
export function initDateFields(root: ParentNode = document): void {
    claimUnenhanced(root.querySelectorAll<HTMLInputElement>('input[name][data-admin-date]')).forEach((input) => {
        const picker = flatpickr(input, { ...baseOptions, ...(JSON.parse(input.dataset.config ?? '{}') as Options) });
        registerAdminFieldCleanup(input, () => picker.destroy());
    });
}
