import { revealField } from './field-errors';

export function initCommonInteractions(): void {
    document.querySelectorAll<HTMLElement>('.flash:not(.alert-important)').forEach((flash) => {
        window.setTimeout(() => {
            flash.style.transition = 'opacity 400ms';
            flash.style.opacity = '0';
            window.setTimeout(() => { flash.hidden = true; }, 400);
        }, 1500);
    });

    document.addEventListener('invalid', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement)) {
            return;
        }

        field.classList.add('invalid');
        const form = field.closest('form');
        const firstInvalid = (form ?? document).querySelector('input:invalid, select:invalid, textarea:invalid');
        if (field !== firstInvalid) {
            return;
        }

        revealField(field);
    }, true);

    document.addEventListener('change', (event) => {
        if (event.target instanceof HTMLElement) {
            event.target.classList.remove('invalid');
        }
    }, true);
}
