import { onBeforeUnmount, ref, watch } from 'vue';
import { useModalViewStore } from '../../admin/store/useModalViewStore';
import { notifyError } from './useNotifier';

type ModalSaveOptions = {
    afterSave: () => void | Promise<void>;
    closesOnSave: boolean;
};

/** Owns submission effects; list reconciliation survives form replacement, but never unmount. */
export function useModalSave(name: string, options: ModalSaveOptions) {
    const modalStore = useModalViewStore();
    const saved = ref(false);
    let disposed = false;

    watch(() => modalStore.state.open, open => {
        if (open && modalStore.state.owner === name) {
            saved.value = false;
        }
    }, { flush: 'sync' });
    onBeforeUnmount(() => {
        disposed = true;
        modalStore.unregisterModal(name);
    });

    async function submit(): Promise<void> {
        if (disposed || modalStore.state.owner !== name || modalStore.state.processing || saved.value) { return; }
        modalStore.form.errors = {};
        const submittedItem = modalStore.form.item;
        const result = await modalStore.sendData();

        if (disposed) { return; }
        const ownsForm = modalStore.state.owner === name && modalStore.form.item === submittedItem;
        // Reconcile the live list even after dismissal; only the submitted form may be closed.
        if (result.ok && options.closesOnSave) {
            if (ownsForm) {
                saved.value = true;
                modalStore.state.open = false;
            }
            await options.afterSave();
            return;
        }
        if (!ownsForm) { return; }
        if (result.ok) {
            await options.afterSave();
            return;
        }
        if (result.errors) {
            const errors: Record<string, string> = modalStore.form.errors;
            Object.entries(result.errors).forEach(([key, messages]) => {
                errors[key] = messages[0];
            });
            return;
        }
        notifyError(result.message);
    }

    return { saved, submit };
}
