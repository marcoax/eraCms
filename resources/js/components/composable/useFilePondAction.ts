import { computed, ref } from 'vue';
import type { ProcessServerConfigFunction } from 'filepond';

export type UploadResponse = { status?: string; data?: unknown; [key: string]: unknown };
export type UploadOptions = {
    url: string;
    fields: () => Record<string, string>;
    serverId: (response: UploadResponse) => string;
    onUploaded: (id: string, response: UploadResponse) => void;
    errorMessage: string;
};

/** Adapts admin JSON responses to FilePond's process contract. */
export function useFilePondUpload(options: UploadOptions) {
    const errorMessage = ref('');
    const pendingRequests = ref(0);
    const process: ProcessServerConfigFunction = (fieldName, file, _metadata, load, error, progress, abort) => {
        errorMessage.value = '';
        let settled = false;
        pendingRequests.value++;
        const settle = () => {
            if (!settled) {
                settled = true;
                pendingRequests.value--;
            }
        };
        const body = new FormData();
        body.append(fieldName, file, file.name);
        for (const [key, value] of Object.entries(options.fields())) {
            body.append(key, value);
        }
        const request = new XMLHttpRequest();
        request.open('POST', options.url);
        request.setRequestHeader('Accept', 'application/json');
        request.upload.onprogress = (event) => progress(event.lengthComputable, event.loaded, event.total);
        const fail = (message = options.errorMessage) => {
            settle();
            errorMessage.value = message;
            error(message);
        };
        request.onerror = () => fail();
        request.ontimeout = () => fail();
        request.onload = () => {
            settle();
            try {
                const response = JSON.parse(request.responseText);
                if (request.status < 200 || request.status >= 300 || response?.status !== 'OK') {
                    throw new Error(response?.msg || response?.message || options.errorMessage);
                }
                const id = options.serverId(response);
                if (typeof id !== 'string' || id === '') {
                    throw new Error(options.errorMessage);
                }
                load(id);
                options.onUploaded(id, response);
            } catch (failure) {
                errorMessage.value = failure instanceof Error && !(failure instanceof SyntaxError) && !(failure instanceof TypeError)
                    ? failure.message : options.errorMessage;
                error(errorMessage.value);
            }
        };
        request.send(body);
        return {
            abort: () => {
                settle();
                request.abort();
                abort();
            },
        };
    };

    return { process, errorMessage, uploading: computed(() => pendingRequests.value > 0) };
}
