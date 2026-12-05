import { beforeAll, beforeEach, describe, expect, it } from 'vitest';
import { initThemeToggle, THEME_STORAGE_KEY, toggleTheme } from './theme';

beforeAll(() => {
    initThemeToggle();
});

beforeEach(() => {
    document.documentElement.classList.remove('dark');
    localStorage.clear();
    document.body.innerHTML = '<button type="button" data-theme-toggle><i id="icon"></i></button>';
});

describe('toggling the admin theme', () => {
    it('switches to dark and stores the choice', () => {
        expect(toggleTheme()).toBe(true);

        expect(document.documentElement.classList.contains('dark')).toBe(true);
        expect(localStorage.getItem(THEME_STORAGE_KEY)).toBe('dark');
    });

    it('switches back to light and stores the choice', () => {
        document.documentElement.classList.add('dark');

        expect(toggleTheme()).toBe(false);

        expect(document.documentElement.classList.contains('dark')).toBe(false);
        expect(localStorage.getItem(THEME_STORAGE_KEY)).toBe('light');
    });

    it('toggles when a click lands inside a theme toggle control', () => {
        document.getElementById('icon').click();

        expect(document.documentElement.classList.contains('dark')).toBe(true);
    });

    it('ignores clicks elsewhere on the page', () => {
        document.body.click();

        expect(document.documentElement.classList.contains('dark')).toBe(false);
        expect(localStorage.getItem(THEME_STORAGE_KEY)).toBeNull();
    });
});
