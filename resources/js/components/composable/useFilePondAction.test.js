import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useFilePondUpload } from './useFilePondAction';

let request;

beforeEach(() => {
    vi.stubGlobal('XMLHttpRequest', vi.fn(function () {
        request = {
            upload: {}, status: 200, open: vi.fn(), setRequestHeader: vi.fn(), send: vi.fn(), abort: vi.fn(),
        };
        return request;
    }));
});

afterEach(() => vi.unstubAllGlobals());

function upload() {
    const onUploaded = vi.fn();
    const callbacks = { load: vi.fn(), error: vi.fn(), progress: vi.fn(), abort: vi.fn() };
    const uploader = useFilePondUpload({
        url: '/admin/api/uploadifiveSingle',
        fields: () => ({ model: 'ProductVariant', key: 'image', Id: '42', myImgType: '3', _token: 'csrf-token' }),
        serverId: (response) => response.data.fullName,
        onUploaded,
        errorMessage: 'Upload failed.',
    });
    const file = new File(['picture'], 'photo.png', { type: 'image/png' });
    const transfer = uploader.process('Filedata', file, {}, callbacks.load, callbacks.error, callbacks.progress, callbacks.abort);
    return { ...uploader, callbacks, file, onUploaded, transfer };
}

describe('FilePond admin upload transport', () => {
    it('posts the file and current association fields and returns the server filename after success', () => {
        const { file, callbacks, onUploaded } = upload();

        expect(request.open).toHaveBeenCalledWith('POST', '/admin/api/uploadifiveSingle');
        const body = request.send.mock.calls[0][0];
        expect(body.get('Filedata').name).toBe(file.name);
        expect(body.get('Filedata').size).toBe(file.size);
        expect(Object.fromEntries([...body.entries()].filter(([key]) => key !== 'Filedata'))).toEqual({
            model: 'ProductVariant', key: 'image', Id: '42', myImgType: '3', _token: 'csrf-token',
        });
        expect(onUploaded).not.toHaveBeenCalled();

        request.responseText = JSON.stringify({ status: 'OK', data: { fullName: 'stored-photo.png' } });
        request.onload();

        expect(callbacks.load).toHaveBeenCalledWith('stored-photo.png');
        expect(onUploaded).toHaveBeenCalledWith('stored-photo.png', { status: 'OK', data: { fullName: 'stored-photo.png' } });
    });
    it.each([
        [422, { status: 'KO', msg: 'Invalid image.' }, 'Invalid image.'],
        [200, { status: 'KO', msg: 'Upload rejected.' }, 'Upload rejected.'],
        [419, { message: 'CSRF token mismatch.' }, 'CSRF token mismatch.'],
        [500, '<html>Server error</html>', 'Upload failed.'],
        [200, { status: 'OK', data: {} }, 'Upload failed.'],
    ])('reports an unusable response (%s) without accepting the file', (status, response, message) => {
        const { callbacks, onUploaded, errorMessage } = upload();
        request.status = status;
        request.responseText = typeof response === 'string' ? response : JSON.stringify(response);

        request.onload();

        expect(callbacks.error).toHaveBeenCalledWith(message);
        expect(errorMessage.value).toBe(message);
        expect(callbacks.load).not.toHaveBeenCalled();
        expect(onUploaded).not.toHaveBeenCalled();
    });

    it('reports progress and aborts the in-flight request', () => {
        const { callbacks, transfer, onUploaded } = upload();

        request.upload.onprogress({ lengthComputable: true, loaded: 5, total: 10 });
        expect(callbacks.progress).toHaveBeenCalledWith(true, 5, 10);

        transfer.abort();
        expect(request.abort).toHaveBeenCalledOnce();
        expect(callbacks.abort).toHaveBeenCalledOnce();
        expect(onUploaded).not.toHaveBeenCalled();
    });

    it.each(['onerror', 'ontimeout'])('reports a transport failure (%s)', (event) => {
        const { callbacks, errorMessage, onUploaded } = upload();

        request[event]();

        expect(errorMessage.value).toBe('Upload failed.');
        expect(callbacks.error).toHaveBeenCalledWith('Upload failed.');
        expect(onUploaded).not.toHaveBeenCalled();
    });

    it('hands consumers the id extracted from the file-manager response', () => {
        const onUploaded = vi.fn();
        const load = vi.fn();
        const uploader = useFilePondUpload({
            url: '/admin/api/filemanager/upload',
            fields: () => ({ _token: 'csrf-token' }),
            serverId: (response) => String(response.id),
            onUploaded,
            errorMessage: 'Upload failed.',
        });
        uploader.process('Filedata', new File(['document'], 'notes.txt'), {}, load, vi.fn(), vi.fn(), vi.fn());
        request.responseText = JSON.stringify({ status: 'OK', data: 'images', id: 17 });

        request.onload();

        expect(load).toHaveBeenCalledWith('17');
        expect(onUploaded).toHaveBeenCalledWith('17', { status: 'OK', data: 'images', id: 17 });
    });

});
