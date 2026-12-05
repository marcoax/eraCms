import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initCommonInteractions } from './common-interactions';

beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = '';
});

afterEach(() => {
    vi.useRealTimers();
    vi.clearAllMocks();
});

describe('common admin interactions', () => {
    it('handles flash messages and form errors', () => {
        document.body.innerHTML = '<header></header><div class="flash">Saved</div><div class="flash alert-important">Keep me</div><form><input required></form><form><input required><input required></form>';
        const header = document.querySelector('header');
        const [otherFormInput, first, second] = document.querySelectorAll('input');
        vi.spyOn(header, 'getBoundingClientRect').mockReturnValue({ height: 50 });
        vi.spyOn(first, 'getBoundingClientRect').mockReturnValue({ top: 200 });
        const querySelector = document.querySelector.bind(document);
        vi.spyOn(document, 'querySelector').mockImplementation((selector) => selector === 'input:invalid, select:invalid, textarea:invalid' ? otherFormInput : querySelector(selector));
        vi.spyOn(first.closest('form'), 'querySelector').mockReturnValue(first);
        const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => {});

        initCommonInteractions();
        vi.advanceTimersByTime(1900);

        expect(document.querySelector('.flash:not(.alert-important)')?.hidden).toBe(true);
        expect(document.querySelector('.alert-important')?.textContent).toBe('Keep me');
        first.dispatchEvent(new Event('invalid'));
        second.dispatchEvent(new Event('invalid'));

        expect(scrollTo).toHaveBeenCalledTimes(1);
        expect(scrollTo).toHaveBeenCalledWith({ top: 120 });
        expect(first.classList.contains('invalid')).toBe(true);
        first.dispatchEvent(new Event('change'));
        expect(first.classList.contains('invalid')).toBe(false);
    });

});
