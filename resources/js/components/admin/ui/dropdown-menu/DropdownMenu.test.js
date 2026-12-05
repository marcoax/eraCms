import { afterEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from './index';
import AdminTooltip from '../../AdminTooltip.vue';
import CheckGridComponent from '../../CheckBoxesGrid/CheckGridComponent.vue';
import en from '../../../../admin/lang/en.json';

let app;
afterEach(() => {
    app?.unmount();
    app = null;
    document.body.innerHTML = '';
});

async function render(template, data = () => ({})) {
    document.body.innerHTML = `<div id="app"><form>${template}</form></div>`;
    app = createApp({
        components: { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger, AdminTooltip, CheckGridComponent },
        data,
    });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    await nextTick();
}

async function open(trigger, key = 'ArrowDown') {
    trigger.focus();
    trigger.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true }));
    await vi.waitFor(() => expect(document.querySelector('[role="menu"]')).not.toBeNull());
}

it.each(['start', 'end'])('opens the in-DOM export menu with %s alignment and preserves tooltip, links and trigger attributes', async (align) => {
    await render(`<div class="btn-group"><dropdown-menu><dropdown-menu-trigger as-child><admin-tooltip text="Export &amp; selected"><button type="button" class="btn btn-info dropdown-toggle" data-role="export-item" aria-label="Export &amp; selected">Export</button></admin-tooltip></dropdown-menu-trigger><dropdown-menu-content align="${align}"><dropdown-menu-item as-child><a href="/exportlist/articles/csv?title=Alpha">CSV</a></dropdown-menu-item><dropdown-menu-item as-child><a href="/exportlist/articles/xlsx?title=Alpha">Excel (.xlsx)</a></dropdown-menu-item></dropdown-menu-content></dropdown-menu></div>`);
    const trigger = document.querySelector('button');
    expect(trigger.classList.contains('btn-info')).toBe(true);
    expect(trigger.dataset.role).toBe('export-item');
    expect(trigger.getAttribute('aria-label')).toBe('Export & selected');
    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    expect(trigger.hasAttribute('data-bs-toggle')).toBe(false);
    trigger.focus();
    await vi.waitFor(() => expect(document.querySelector('[role="tooltip"]')?.textContent).toBe('Export & selected'));

    await open(trigger);
    const menu = document.querySelector('[role="menu"]');
    expect(menu.dataset.align).toBe(align);
    expect(document.querySelector('#app').contains(menu)).toBe(false);
    expect(trigger.getAttribute('aria-expanded')).toBe('true');
    const items = [...menu.querySelectorAll('[role="menuitem"]')];
    expect(items.map(item => item.getAttribute('href'))).toEqual(['/exportlist/articles/csv?title=Alpha', '/exportlist/articles/xlsx?title=Alpha']);
    await vi.waitFor(() => expect(document.activeElement).toBe(items[0]));
    items[0].dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    await vi.waitFor(() => expect(document.activeElement).toBe(items[1]));
    items[1].dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    await vi.waitFor(() => expect(document.querySelector('[role="menu"]')).toBeNull());
    await vi.waitFor(() => expect(document.activeElement).toBe(trigger));
});

it('opens on pointer input, closes outside, and cleans up an open portal on unmount', async () => {
    await render('<dropdown-menu><dropdown-menu-trigger type="button">Export</dropdown-menu-trigger><dropdown-menu-content><dropdown-menu-item>CSV</dropdown-menu-item></dropdown-menu-content></dropdown-menu>');
    const trigger = document.querySelector('button');
    trigger.dispatchEvent(new PointerEvent('pointerdown', { button: 0, bubbles: true, pointerType: 'touch' }));
    trigger.click();
    await vi.waitFor(() => expect(document.querySelector('[role="menu"]')).not.toBeNull());
    document.body.dispatchEvent(new PointerEvent('pointerdown', { button: 0, bubbles: true, pointerType: 'mouse' }));
    await vi.waitFor(() => expect(document.querySelector('[role="menu"]')).toBeNull());
    await open(trigger);
    app.unmount();
    app = null;
    await nextTick();
    expect(document.querySelector('[role="menu"]')).toBeNull();
});

it('selects and deselects real grid items by keyboard and keeps the master checkbox synchronized without submitting', async () => {
    await render('<check-grid-component :data="items" field="categories" :value="[]"></check-grid-component>', () => ({ items: [{ id: 1, title: 'First' }, { id: 2, title: 'Second' }] }));
    const submit = vi.fn(event => event.preventDefault());
    document.querySelector('form').addEventListener('submit', submit);
    const trigger = document.querySelector('button');
    const checkboxes = () => [...document.querySelectorAll('input[type="checkbox"]')];
    expect(trigger.getAttribute('aria-label')).toBe('Selection options');

    await open(trigger);
    expect(document.querySelector('[role="menu"]').dataset.align).toBe('end');
    const selectAll = document.querySelector('[role="menuitem"]');
    await vi.waitFor(() => expect(document.activeElement).toBe(selectAll));
    selectAll.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    await vi.waitFor(() => expect(checkboxes().map(input => input.checked)).toEqual([true, true, true]));
    await vi.waitFor(() => expect(document.querySelector('[role="menu"]')).toBeNull());

    await open(trigger);
    const deselectAll = document.querySelectorAll('[role="menuitem"]')[1];
    deselectAll.click();
    await vi.waitFor(() => expect(checkboxes().map(input => input.checked)).toEqual([false, false, false]));
    await vi.waitFor(() => expect(document.querySelector('[role="menu"]')).toBeNull());

    checkboxes()[0].click();
    await nextTick();
    expect(checkboxes().map(input => input.checked)).toEqual([true, true, true]);
    checkboxes()[1].click();
    await nextTick();
    expect(checkboxes().map(input => input.checked)).toEqual([false, false, true]);
    checkboxes()[0].click();
    await nextTick();
    checkboxes()[0].click();
    await nextTick();
    expect(checkboxes().map(input => input.checked)).toEqual([false, false, false]);
    expect(submit).not.toHaveBeenCalled();
});
