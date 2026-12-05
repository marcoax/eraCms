import { createApp, h, ref } from 'vue';
import AdminFileUpload from '../components/admin/AdminFileUpload.vue';
import { refreshMediaGallery } from './media-gallery';
import { ariaAttributes, claimUnenhanced, registerAdminFieldCleanup } from './admin-fields';
import { adminRequest } from './admin-request';
import { adminServerPath, currentSection } from './admin-globals';

type CropperInstance = {
    destroy(): void;
    zoom(amount: number): void;
    getCroppedCanvas(options: CanvasOptions): HTMLCanvasElement | null;
};
type CanvasOptions = { fillColor?: string; format?: string; extension?: string; width?: number; height?: number; imageSmoothingEnabled: boolean; imageSmoothingQuality: string };
type CropperOptions = { aspectRatio?: number; viewMode: number; dragMode: string };
type CropperConstructor = new (image: HTMLImageElement, options: CropperOptions) => CropperInstance;
/** Declared once in PHP by `DataCropper::clientConfig()`. */
type CropperConfig = { cropper: CropperOptions; canvas: CanvasOptions };

declare global {
    interface Window { Cropper: CropperConstructor }
}

/** Enhances the Blade cropper fields and the media cropper: `AdminFileUpload` picks the image, Cropper.js crops it. */
export function initCropperFields(root: ParentNode = document): void {
    claimUnenhanced(root.querySelectorAll<HTMLInputElement>('input[data-admin-cropper]')).forEach((input) => {
        const key = input.dataset.adminCropper;
        const image = root.querySelector<HTMLImageElement>(`[id="cropper-container-${key}"]`)!;
        const data = root.querySelector<HTMLInputElement>(`[id="cropper-data-${key}"]`)!;
        const filename = root.querySelector<HTMLInputElement>(`[id="cropper-filename-${key}"]`)!;
        const toolbar = root.querySelector<HTMLElement>(`[id="cropper-toolbar-${key}"]`)!;
        toolbar.hidden = true;
        const error = root.querySelector<HTMLElement>(`[id="cropper-error-${key}"]`)!;
        const uploadStatus = root.querySelector<HTMLElement>(`[id="cropper-upload-status-${key}"]`);
        const progress = uploadStatus?.querySelector<HTMLProgressElement>('progress');
        const progressCaption = uploadStatus?.querySelector<HTMLElement>('[data-cropper-progress-caption]');
        const { cropper: options, canvas: canvasOptions } = JSON.parse(input.dataset.config ?? '{}') as CropperConfig;
        let cropper: CropperInstance | undefined;
        let objectUrl: string | undefined;
        let selectedName = '';
        const saving = ref(false);
        const form = input.closest('form');
        const controller = new AbortController();
        const signal = controller.signal;
        let updateTimer: ReturnType<typeof setTimeout> | undefined;
        let resetTimer: ReturnType<typeof setTimeout> | undefined;

        function clear(): void {
            cropper?.destroy();
            cropper = undefined;
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = undefined;
            }
            image.removeAttribute('src');
            data.value = '';
            filename.value = '';
            selectedName = '';
            error.textContent = '';
            toolbar.hidden = true;
        }

        function update(): boolean {
            if (!cropper) return false;
            const canvas = cropper.getCroppedCanvas(canvasOptions);
            if (!canvas) return false;
            const mime = `image/${canvasOptions.format || 'jpeg'}`;
            data.value = canvas.toDataURL(mime);
            filename.value = selectedName;
            return true;
        }

        function selectFile(file: File): void {
            if (saving.value) return;
            clear();
            selectedName = file.name;
            objectUrl = URL.createObjectURL(file);
            image.src = objectUrl;
            cropper = new window.Cropper(image, options);
            toolbar.hidden = false;
        }
        const container = document.createElement('div');
        input.replaceWith(container);
        const app = createApp({
            render: () => h(AdminFileUpload, {
                id: input.id,
                destination: 'cropper',
                accept: input.accept,
                inputAttributes: ariaAttributes(input),
                texts: JSON.parse(input.dataset.texts!),
                disabled: saving.value,
                onSelected: selectFile,
            }),
        });
        app.mount(container);
        registerAdminFieldCleanup(container, () => {
            controller.abort();
            clearTimeout(updateTimer);
            clearTimeout(resetTimer);
            clear();
            app.unmount();
        });
        image.addEventListener('ready', update, { signal });
        image.addEventListener('cropend', update, { signal });
        for (const [action, amount] of [['in', 0.1], ['out', -0.1]] as const) {
            root.querySelector(`#cropper-zoom-${action}-${key}`)?.addEventListener('click', () => {
                cropper?.zoom(amount);
                clearTimeout(updateTimer);
                updateTimer = setTimeout(update, 100);
            }, { signal });
        }
        root.querySelector(`#cropper-preview-${key}`)?.addEventListener('cropper-preview', update, { signal });
        form?.addEventListener('reset', () => {
            clearTimeout(resetTimer);
            resetTimer = setTimeout(clear);
        }, { signal });

        root.querySelector<HTMLButtonElement>(`[id="cropper-save-${key}"]`)?.addEventListener('click', async (event) => {
            event.preventDefault();
            if (saving.value || !update()) return;
            saving.value = true;
            const save = event.currentTarget as HTMLButtonElement;
            save.disabled = true;
            toolbar.querySelectorAll<HTMLButtonElement>('button').forEach((button) => { button.disabled = true; });
            if (uploadStatus && progress && progressCaption) {
                uploadStatus.hidden = false;
                uploadStatus.querySelector<HTMLElement>('[data-cropper-upload-filename]')!.textContent = selectedName;
                progress.value = 0;
                progressCaption.textContent = uploadStatus.dataset.uploadingCaption!;
            }
            error.textContent = '';
            try {
                const recordId = root.querySelector<HTMLInputElement>('#itemId')?.value ?? '';
                const payload = new URLSearchParams({
                    image: data.value,
                    filename: filename.value,
                    myImgType: form?.querySelector<HTMLInputElement>('[name="myImgType"]:checked')?.value ?? '',
                });
                const result = await adminRequest<string>({
                    url: `${adminServerPath()}/api/cropperMedia/${encodeURIComponent(currentSection())}/${recordId}`, method: 'POST', data: payload, notifyError: false,
                    onUploadProgress: progress && progressCaption ? (event) => {
                        if (!event.lengthComputable || event.total === 0) {
                            progress.removeAttribute('value');
                            progressCaption.textContent = uploadStatus!.dataset.uploadingCaption!;
                            return;
                        }
                        const percent = Math.floor(event.loaded / event.total * 100);
                        progress.value = percent;
                        progressCaption.textContent = percent === 100 ? uploadStatus!.dataset.savingCaption! : `${uploadStatus!.dataset.uploadingCaption} ${percent}%`;
                    } : undefined,
                });
                if (!result.ok) throw new Error(result.message);
                await refreshMediaGallery(result.data ?? '');
                clear();
            } catch (failure) {
                error.textContent = failure instanceof Error ? failure.message : 'Unable to save image.';
            } finally {
                saving.value = false;
                save.disabled = false;
                toolbar.querySelectorAll<HTMLButtonElement>('button').forEach((button) => { button.disabled = false; });
                if (uploadStatus) uploadStatus.hidden = true;
            }
        }, { signal });
    });
}
