import { afterEach, expect, it, vi } from 'vitest';
import { createApp, h, nextTick } from 'vue';
import ModalComponent from './ModalComponent.vue';

let app;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    document.body.style.removeProperty('overflow');
});

it('expands and restores the modal with its header button, then closes it', async () => {
    document.body.innerHTML = '<div id="app"></div>';
    const close = vi.fn();
    app = createApp({
        render: () => h(ModalComponent, { show: true, hideFooter: true, size: 'modal-md', onClose: close }),
    });
    app.config.globalProperties.$t = (key) => key;
    app.mount('#app');

    document.querySelector('[aria-label="admin.label.expand_modal"]').click();
    await nextTick();

    expect(document.querySelector('.vue-modal').classList.contains('w-full')).toBe(true);
    expect(document.querySelector('[aria-label="admin.label.collapse_modal"]')).not.toBeNull();
    expect(close).not.toHaveBeenCalled();

    document.querySelector('[aria-label="admin.label.collapse_modal"]').click();
    await nextTick();

    expect(document.querySelector('.vue-modal').classList.contains('modal-md')).toBe(true);
    document.querySelector('[aria-label="admin.label.close"]').click();
    expect(close).toHaveBeenCalledOnce();
});

it('names the close button with the label the caller passes', () => {
    document.body.innerHTML = '<div id="app"></div>';
    app = createApp({
        render: () => h(ModalComponent, { show: true, hideFooter: true, canEnlarge: false, closeLabel: 'Close' }),
    });
    app.config.globalProperties.$t = (key) => key;
    app.mount('#app');

    expect(document.querySelector('.vue-modal-close').getAttribute('aria-label')).toBe('Close');
});
