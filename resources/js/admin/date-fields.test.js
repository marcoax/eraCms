import { describe, expect, it } from 'vitest';
import { initDateFields } from './date-fields';

const dateConfig = `data-admin-date data-config='{"dateFormat":"d-m-Y"}'`;
const timeConfig = `data-admin-date data-config='{"dateFormat":"H:i","enableTime":true,"noCalendar":true}'`;

function render(html) {
    document.body.innerHTML = `<form>${html}</form>`;
    initDateFields();
    return document.querySelector('form');
}

function submitted(form) {
    return Array.from(new FormData(form).entries());
}

function pickerOf(name) {
    return document.querySelector(`input[name="${name}"]`)._flatpickr;
}

function clearByTyping(name) {
    const input = document.querySelector(`input[name="${name}"]`);
    input.value = '';
    input.dispatchEvent(new FocusEvent('blur'));
}

describe('admin date fields', () => {
    it('keeps the initial d-m-Y date and submits a picked one in the same format', () => {
        const form = render(`<input type="text" ${dateConfig} name="date" value="15-04-2026">`);

        expect(submitted(form)).toEqual([['date', '15-04-2026']]);

        pickerOf('date').setDate(new Date(2026, 2, 4), true);

        expect(submitted(form)).toEqual([['date', '04-03-2026']]);
    });

    it('lets a date be emptied and keeps a required one validated by the browser', () => {
        const form = render(`<input type="text" ${dateConfig} name="date" value="15-04-2026" required>`);
        const input = document.querySelector('input[name="date"]');

        expect(input.readOnly).toBe(false);

        clearByTyping('date');

        expect(submitted(form)).toEqual([['date', '']]);
        expect(input.checkValidity()).toBe(false);
    });

    it('submits a time-only value as HH:mm, kept on reopening and emptied on request', () => {
        const form = render(`<input type="text" ${timeConfig} name="time" value="14:30">`);
        const picker = pickerOf('time');

        expect(submitted(form)).toEqual([['time', '14:30']]);
        expect(picker.config.noCalendar).toBe(true);

        picker.setDate('09:05', true);
        expect(submitted(form)).toEqual([['time', '09:05']]);

        clearByTyping('time');
        expect(submitted(form)).toEqual([['time', '']]);
    });

    it('takes the format from the field configuration, not from its CSS class', () => {
        const form = render(`<input type="text" class="form-control datepicker" data-admin-date data-config='{"dateFormat":"Y/m/d"}' name="date" value="">`);

        pickerOf('date').setDate(new Date(2026, 2, 4), true);

        expect(submitted(form)).toEqual([['date', '2026/03/04']]);
    });

    it('leaves the nameless date inputs Vue renders itself alone', () => {
        render(`<input type="text" ${dateConfig}>`);

        expect(document.querySelector('input')._flatpickr).toBeUndefined();
    });
});
