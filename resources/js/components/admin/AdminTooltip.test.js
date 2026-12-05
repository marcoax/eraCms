import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import AdminTooltip from './AdminTooltip.vue';
import ClearInputBtnComponent from './partial/ClearInputBtnComponent.vue';
import CopyInputBtnComponent from './partial/CopyInputBtnComponent.vue';
import en from '../../admin/lang/en.json';
import { mountAdminTooltips } from '../../admin/tooltips';

let app;
let dispose;
afterEach(() => {
    dispose?.();
    dispose = null;
    app?.unmount();
    app = null;
    document.body.innerHTML = '';
    vi.useRealTimers();
});

async function render(template, methods = {}) {
    document.body.innerHTML = `<div id="app"><form>${template}</form></div>`;
    app = createApp({ components: { AdminTooltip, ClearInputBtnComponent, CopyInputBtnComponent }, methods });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    await nextTick();
}

it('opens a Blade tooltip on keyboard focus, closes on Escape, and preserves the link action and classes', async () => {
    const action = vi.fn();
    await render('<admin-tooltip text="Edit"><a href="/edit/42" class="btn" @click.prevent="action">Edit</a></admin-tooltip>', { action });
    const link = document.querySelector('a');
    expect(link.parentElement.tagName).toBe('FORM');
    expect(link.className).toBe('btn');
    expect(link.getAttribute('href')).toBe('/edit/42');
    expect(link.hasAttribute('title')).toBe(false);
    expect(document.querySelector('[role="tooltip"]')).toBeNull();

    link.focus();
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Edit'));
    expect(link.getAttribute('aria-describedby')).toBe(document.querySelector('[role="tooltip"]').id);
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')).toBeNull());
    link.click();
    expect(action).toHaveBeenCalledTimes(1);
});

it('opens on mouse hover after the configured delay without opening on touch', async () => {
    vi.useFakeTimers();
    await render('<admin-tooltip text="Help" side="left"><button type="button">Help</button></admin-tooltip>');
    const button = document.querySelector('button');
    button.dispatchEvent(new PointerEvent('pointermove', { pointerType: 'touch' }));
    await vi.advanceTimersByTimeAsync(300);
    expect(document.querySelector('[role="tooltip"]')).toBeNull();
    button.dispatchEvent(new PointerEvent('pointermove', { pointerType: 'mouse' }));
    await vi.advanceTimersByTimeAsync(299);
    expect(document.querySelector('[role="tooltip"]')).toBeNull();
    await vi.advanceTimersByTimeAsync(1);
    await nextTick();
    expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Help');
    expect(document.querySelector('[data-slot="tooltip-content"]').dataset.side).toBe('left');
    button.dispatchEvent(new Event('blur'));
    await nextTick();
    await vi.advanceTimersByTimeAsync(100);
    expect(document.querySelector('[role="tooltip"]')).toBeNull();
});

it('keeps clear and copy controls keyboard-accessible, forwards classes, and does not submit the form', async () => {
    const reset = vi.fn();
    const copy = vi.fn();
    await render('<clear-input-btn-component class="input-group-text" @reset="reset"></clear-input-btn-component><copy-input-btn-component class="btn-gray" @copy="copy"></copy-input-btn-component>', { reset, copy });
    const submit = vi.fn(event => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);
    const [clearButton, copyButton] = document.querySelectorAll('button');
    expect(clearButton.getAttribute('aria-label')).toBe('Clear');
    expect(copyButton.getAttribute('aria-label')).toBe('Copy content to clipboard');
    expect(clearButton.classList.contains('input-group-text')).toBe(true);
    expect(copyButton.classList.contains('btn-gray')).toBe(true);
    clearButton.click();
    copyButton.click();
    expect(reset).toHaveBeenCalledTimes(1);
    expect(copy).toHaveBeenCalledTimes(1);
    expect(submit).not.toHaveBeenCalled();
});

it('mounts injected tooltip HTML literally and cleans up an open portal when disposed', async () => {
    document.body.innerHTML = '<div id="sidebar"><admin-tooltip text="Delete &amp; confirm"><a href="#" data-delete-image aria-label="Delete">{{ literal }}</a></admin-tooltip></div>';
    const root = document.getElementById('sidebar');
    dispose = mountAdminTooltips(root);
    const link = root.querySelector('a');
    expect(link.textContent).toBe('{{ literal }}');
    expect(link.hasAttribute('data-delete-image')).toBe(true);
    link.focus();
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Delete & confirm'));

    dispose();
    await nextTick();
    expect(document.querySelector('[role="tooltip"]')).toBeNull();
    expect(root.querySelector('a')).toBeNull();
});
