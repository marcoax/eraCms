/** `localStorage` key holding the admin colour scheme chosen by the user. */
export const THEME_STORAGE_KEY = 'admin-theme';

/**
 * Switches the admin between light and dark and remembers the choice.
 * The inline script in `admin/common/head-theme.blade.php` applies it on the next load.
 */
export function toggleTheme(): boolean {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem(THEME_STORAGE_KEY, isDark ? 'dark' : 'light');
    return isDark;
}

/** Delegated listener: any `[data-theme-toggle]` control, including ones rendered later, toggles the theme. */
export function initThemeToggle(): void {
    document.addEventListener('click', (event) => {
        if ((event.target as Element | null)?.closest('[data-theme-toggle]')) {
            toggleTheme();
        }
    });
}
