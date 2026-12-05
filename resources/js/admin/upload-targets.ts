import vueFilePond from 'vue-filepond';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type/dist/filepond-plugin-file-validate-type.esm.js';
import FilePondPluginImagePreview from 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.esm.js';
import 'filepond/dist/filepond.min.css';
import 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.css';
import type { UploadOptions, UploadResponse } from '../components/composable/useFilePondAction';
import { adminServerPath } from './admin-globals';

/** FilePond component with the plugins every admin upload uses. */
export const FilePond = vueFilePond(FilePondPluginFileValidateType, FilePondPluginImagePreview);

export type UploadTargetName = 'single' | 'media' | 'library' | 'modal';

/** Texts of an upload built by `admin_upload_texts()`: `photo` is empty when the upload accepts no image. */
export type UploadTexts = { drop: string; browse: string; extensions: string[]; hint: string; photo: string; error: string };

/** The record an upload attaches to; the form supplies image type and token when the upload starts. */
export type UploadContext = { form?: HTMLFormElement | null; model?: string; recordId?: string; key?: string; section?: string };

export type UploadTarget = Pick<UploadOptions, 'url' | 'fields' | 'serverId'>;

/** The value the form would submit for `name`: for a radio group, the checked one. */
function formValue(form: HTMLFormElement | null, name: string): string {
    const value = form ? new FormData(form).get(name) : null;
    return typeof value === 'string' ? value : '';
}

/** Endpoint of a field upload: the record joins the path, the section that authorizes it goes in the query. */
function fieldUploadUrl(endpoint: string, recordId: string, section: string): string {
    return `${adminServerPath()}/api/${endpoint}${recordId ? `/${recordId}` : ''}?section=${encodeURIComponent(section)}`;
}

function pageToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

const targets: Record<UploadTargetName, (context: Required<UploadContext>) => UploadTarget> = {
    single: ({ form, model, recordId, key, section }) => ({
        url: fieldUploadUrl(`uploadifiveSingle/${model}`, recordId, section),
        fields: () => ({ myImgType: formValue(form, 'myImgType'), key, _token: formValue(form, '_token') }),
        serverId: (response: UploadResponse) => {
            const data = response.data as { fullName?: unknown } | undefined;
            return typeof data?.fullName === 'string' ? data.fullName : '';
        },
    }),
    media: ({ form, recordId, section }) => ({
        url: `${adminServerPath()}/api/uploadifiveMedia/${encodeURIComponent(section)}/${recordId}`,
        fields: () => ({ myImgType: formValue(form, 'myImgType'), _token: formValue(form, '_token') }),
        serverId: (response: UploadResponse) => (typeof response.data === 'string' ? response.data : ''),
    }),
    library: () => ({
        url: `${adminServerPath()}/api/filemanager/upload`,
        fields: () => ({ _token: pageToken() }),
        serverId: (response: UploadResponse) => String(response.id ?? ''),
    }),
    /** Single-file field of the quick edit modal (ModalUploadField). */
    modal: ({ model, key, recordId, section }) => ({
        url: fieldUploadUrl(`filePond/${model}/${key}`, recordId, section),
        fields: () => ({ _token: pageToken() }),
        serverId: (response: UploadResponse) => {
            const data = response.data as { file_name?: unknown } | undefined;
            return typeof data?.file_name === 'string' ? data.file_name : '';
        },
    }),
};

/** Endpoint, payload fields and returned id of an admin upload target. */
export function uploadTarget(name: UploadTargetName, context: UploadContext = {}): UploadTarget {
    const { form = null, model = '', recordId = '', key = '', section = '' } = context;
    return targets[name]({ form, model, recordId, key, section });
}
