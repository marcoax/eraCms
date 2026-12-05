/** Admin tokens copied into the editor iframe, which does not inherit the page's CSS. */
const CONTENT_TOKENS = ['--card', '--foreground', '--primary', '--border'];

/** Content CSS for the editor iframe: it repaints only when the admin is dark, light keeps the skin's own content. */
export const EDITOR_CONTENT_STYLE = `
html.dark { color-scheme: dark; }
html.dark body { background-color: var(--card); color: var(--foreground); }
html.dark a { color: var(--primary); }
html.dark table, html.dark td, html.dark th { border-color: var(--border); }
`;

interface ThemedEditor {
    getDoc(): Document;
    on(event: string, callback: () => void): void;
}

/** Mirrors the admin theme into the editor iframe now and on every later light/dark switch. */
export function followAdminTheme(editor: ThemedEditor): void {
    const sync = () => {
        const page = document.documentElement;
        const frame = editor.getDoc()?.documentElement;
        if (!frame) return;
        const tokens = getComputedStyle(page);
        CONTENT_TOKENS.forEach((token) => frame.style.setProperty(token, tokens.getPropertyValue(token)));
        frame.classList.toggle('dark', page.classList.contains('dark'));
    };

    sync();
    const observer = new MutationObserver(sync);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    editor.on('remove', () => observer.disconnect());
}
