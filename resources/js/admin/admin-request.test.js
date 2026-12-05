import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { adminRequest } from './admin-request';
import { notifyConfirm, notifyError } from '../components/composable/useNotifier';
import i18n from './i18n/i18n';

vi.mock('../components/composable/useNotifier', () => ({ notifyError: vi.fn(), notifyConfirm: vi.fn() }));

beforeEach(() => {
    vi.clearAllMocks();
    i18n.global.locale.value = 'en';
    document.head.innerHTML = '<meta name="csrf-token" content="csrf">';
    vi.stubGlobal('fetch', vi.fn(async () => Response.json({ status: 'OK', msg: 'Saved', data: { id: 7 } })));
});

afterEach(() => vi.unstubAllGlobals());

describe('admin request with upload progress', () => {
    let request;
    beforeEach(() => {
        vi.stubGlobal('XMLHttpRequest', vi.fn(function () {
            request = { upload: {}, open: vi.fn(), setRequestHeader: vi.fn(), send: vi.fn(), getResponseHeader: vi.fn(() => 'application/json'), status: 200 };
            return request;
        }));
    });

    it('reports uploaded bytes and preserves the encoded payload, CSRF header and response envelope', async () => {
        const progress = vi.fn();
        const pending = adminRequest({ url: '/admin/api/cropperMedia', method: 'POST',
            data: new URLSearchParams({ image: 'data:image/png;base64,a+b=', filename: 'foto estate.png' }), onUploadProgress: progress });
        expect(request.open).toHaveBeenCalledWith('POST', '/admin/api/cropperMedia');
        expect(Object.fromEntries(new URLSearchParams(request.send.mock.calls[0][0]))).toEqual({ image: 'data:image/png;base64,a+b=', filename: 'foto estate.png' });
        expect(request.setRequestHeader).toHaveBeenCalledWith('X-CSRF-TOKEN', 'csrf');
        expect(request.setRequestHeader).toHaveBeenCalledWith('Content-Type', 'application/x-www-form-urlencoded;charset=UTF-8');
        const event = { lengthComputable: true, loaded: 5, total: 10 };
        request.upload.onprogress(event);
        expect(progress).toHaveBeenCalledWith(event);
        request.responseText = JSON.stringify({ status: 'OK', data: 'images' });
        request.onload();
        expect(await pending).toEqual({ ok: true, message: '', data: 'images' });
        expect(fetch).not.toHaveBeenCalled();
    });

    it.each([
        [200, { status: 'KO', msg: 'Rejected.' }, 'Rejected.'],
        [422, { errors: { image: ['Invalid image.'] } }, 'Invalid image.'],
        [500, '<html>Error</html>', 'Something went wrong'],
    ])('preserves failure handling for an upload response with HTTP %s', async (status, response, message) => {
        const pending = adminRequest({ url: '/admin/api/cropperMedia', method: 'POST', onUploadProgress: vi.fn(), notifyError: false });
        request.status = status;
        request.responseText = typeof response === 'string' ? response : JSON.stringify(response);
        request.onload();
        expect(await pending).toEqual({ ok: false, message, data: null, ...(response.errors ? { errors: response.errors } : {}) });
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('preserves multipart, AJAX and CSRF headers and returns the raw editor payload with upload progress', async () => {
        const data = new FormData();
        data.append('file', new Blob(['image'], { type: 'image/png' }), 'image.png');
        const pending = adminRequest({ url: '/admin/api/tinymce/upload', method: 'POST', data, responseFormat: 'json', onUploadProgress: vi.fn() });
        expect(request.send).toHaveBeenCalledWith(data);
        expect(request.setRequestHeader.mock.calls).toEqual([
            ['X-CSRF-TOKEN', 'csrf'], ['X-Requested-With', 'XMLHttpRequest'], ['Accept', 'application/json'],
        ]);
        request.responseText = JSON.stringify({ location: '/media/tinymce/image.png' });
        request.onload();

        expect(await pending).toEqual({ ok: true, message: '', data: { location: '/media/tinymce/image.png' } });
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('rejects an upload redirect even when the final page is valid JSON', async () => {
        const pending = adminRequest({ url: '/admin/api/tinymce/upload', method: 'POST', responseFormat: 'json', onUploadProgress: vi.fn() });
        request.responseURL = new URL('/admin/login', document.baseURI).href;
        request.responseText = JSON.stringify({ location: '/image.png' });
        request.onload();

        expect(await pending).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
    });

    it.each(['onerror', 'ontimeout', 'onabort'])('resolves a failed upload on %s instead of leaving the caller pending', async (event) => {
        const pending = adminRequest({ url: '/admin/api/cropperMedia', method: 'POST', onUploadProgress: vi.fn() });
        request[event]();
        expect(await pending).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError).toHaveBeenCalledWith('Something went wrong');
    });
});

describe('admin request', () => {
    it('preserves the root media id returned by the library upload endpoint', async () => {
        fetch.mockResolvedValueOnce(Response.json({ status: 'OK', data: 'images', id: 17 }));
        const result = await adminRequest({ url: '/admin/api/filemanager/upload', method: 'POST' });
        expect(result).toEqual({ ok: true, message: '', data: 'images', id: 17 });
    });

    it('resolves with the message and data of a successful response', async () => {
        const result = await adminRequest({ url: '/admin/api/list-field/articles/1', method: 'PATCH', data: { field: 'title', value: 'New' } });

        expect(result).toEqual({ ok: true, message: 'Saved', data: { id: 7 } });
        const [url, options] = fetch.mock.calls[0];
        expect(url).toBe('/admin/api/list-field/articles/1');
        expect(options.method).toBe('PATCH');
        expect(JSON.parse(options.body)).toEqual({ field: 'title', value: 'New' });
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('sends the CSRF token from the meta tag in the header', async () => {
        await adminRequest({ url: '/admin/api/delete/Article/1', method: 'DELETE' });

        expect(fetch.mock.calls[0][1].headers['X-CSRF-TOKEN']).toBe('csrf');
    });

    it('treats an empty 2xx response as a success', async () => {
        fetch.mockResolvedValueOnce(new Response(''));

        expect(await adminRequest({ url: '/admin/api/updateMediaSortList', method: 'POST' })).toEqual({ ok: true, message: '', data: null });
    });

    it('puts the data of a GET in the query string', async () => {
        await adminRequest({ url: '/admin/api/file-manager/grid', data: { collection: 'images' } });

        expect(fetch.mock.calls[0][0]).toBe('/admin/api/file-manager/grid?collection=images');
        expect(fetch.mock.calls[0][1].body).toBeUndefined();
    });

    it('leaves undefined and null GET parameters out of the query string', async () => {
        await adminRequest({ url: '/admin/api/file-manager/grid', data: { collection: 'images', page: undefined, tag: null } });

        expect(fetch.mock.calls[0][0]).toBe('/admin/api/file-manager/grid?collection=images');
    });

    it('fails and notifies on an HTTP error, joining validation errors and keeping them per field', async () => {
        fetch.mockResolvedValueOnce(Response.json({ message: 'Invalid', errors: { value: ['Title is required'] } }, { status: 422 }));

        const result = await adminRequest({ url: '/admin/api/list-field/articles/1', method: 'PATCH' });

        expect(result).toEqual({ ok: false, message: 'Title is required', data: null, errors: { value: ['Title is required'] } });
        expect(notifyError).toHaveBeenCalledWith('Title is required');
    });

    it('fails on a 2xx response whose status is KO, with its message', async () => {
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Media in use' }));

        const result = await adminRequest({ url: '/admin/api/file-manager/delete/5', method: 'DELETE' });

        expect(result.ok).toBe(false);
        expect(result.message).toBe('Media in use');
        expect(notifyError).toHaveBeenCalledWith('Media in use');
    });

    it.each([
        ['a network failure', async () => { throw new TypeError('offline'); }],
        ['a non-JSON page, such as the login form', async () => new Response('<html>login</html>')],
    ])('fails with a generic message on %s', async (_label, failure) => {
        fetch.mockImplementationOnce(failure);

        const result = await adminRequest({ url: '/admin/api/delete/Article/1', method: 'DELETE' });

        expect(result).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError).toHaveBeenCalledWith('Something went wrong');
    });

    it('leaves the error to a caller that handles it', async () => {
        fetch.mockResolvedValueOnce(Response.json({ status: 'KO', msg: 'Upload failed.' }, { status: 422 }));

        const result = await adminRequest({ url: '/admin/api/cropperMedia', method: 'POST', notifyError: false });

        expect(result.message).toBe('Upload failed.');
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('asks for confirmation first, with the translated defaults, and sends nothing when it is declined', async () => {
        i18n.global.locale.value = 'it';
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: false });

        const result = await adminRequest({ url: '/admin/api/delete/Article/1', method: 'DELETE', confirm: { title: 'Elimina immagine' } });

        expect(notifyConfirm).toHaveBeenCalledWith('Elimina immagine', '<h3>Sei sicuro?</h3>', 'Sì', 'No', { text: '', destructive: false });
        expect(fetch).not.toHaveBeenCalled();
        expect(result.ok).toBe(false);
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('sends the request once the confirmation is accepted', async () => {
        notifyConfirm.mockResolvedValueOnce({ isConfirmed: true });

        const result = await adminRequest({ url: '/admin/api/delete/Article/1', method: 'DELETE', confirm: { title: 'Delete Item' } });

        expect(fetch).toHaveBeenCalledOnce();
        expect(result.ok).toBe(true);
    });
});


describe('admin response formats', () => {
    it.each([
        ['suggest options', [{ id: '01', value: 'First' }]],
        ['an empty suggest result', []],
        ['the editor upload location', { location: '/media/tinymce/image.png' }],
    ])('returns %s as the raw JSON payload', async (_label, payload) => {
        fetch.mockResolvedValueOnce(Response.json(payload));

        expect(await adminRequest({ url: '/admin/api/suggest', responseFormat: 'json' })).toEqual({ ok: true, message: '', data: payload });
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('returns an HTML fragment with AJAX headers and rejects redirects at the transport', async () => {
        const fragment = '<li data-id="17">Image</li>';
        fetch.mockResolvedValueOnce(new Response(fragment, { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }));

        expect(await adminRequest({ url: '/admin/api/updateHtml/images/Article/7', responseFormat: 'html' })).toEqual({ ok: true, message: '', data: fragment });
        expect(fetch.mock.calls[0][1]).toMatchObject({
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': 'csrf', Accept: 'application/json' },
            credentials: 'same-origin', redirect: 'error',
        });
        expect(notifyError).not.toHaveBeenCalled();
    });

    it.each([
        [401, 'html'], [401, 'json'], [403, 'envelope'], [403, 'json'],
        [419, 'envelope'], [500, 'envelope'], [500, 'html'],
    ])('normalizes HTTP %s for %s without exposing the response page', async (status, responseFormat) => {
        fetch.mockResolvedValueOnce(new Response('<html><body>Server failure</body></html>', { status, headers: { 'Content-Type': 'text/html' } }));

        expect(await adminRequest({ url: '/admin/api/action', responseFormat })).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
    });

    it.each(['envelope', 'json', 'html'])('preserves 422 field errors for %s and leaves feedback to the caller', async (responseFormat) => {
        fetch.mockResolvedValueOnce(Response.json({ message: 'Invalid', errors: { file: ['Invalid image.', 'Image is too large.'] } }, { status: 422 }));

        expect(await adminRequest({ url: '/admin/api/action', responseFormat, notifyError: false })).toEqual({
            ok: false, message: 'Invalid image. Image is too large.', data: null, errors: { file: ['Invalid image.', 'Image is too large.'] },
        });
        expect(notifyError).not.toHaveBeenCalled();
    });

    it.each(['envelope', 'json', 'html'])('normalizes network failure once for %s', async (responseFormat) => {
        fetch.mockRejectedValueOnce(new TypeError('offline'));

        expect(await adminRequest({ url: '/admin/api/action', responseFormat })).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
    });

    it.each(['envelope', 'json', 'html'])('rejects a followed redirect even if its final body is valid %s', async (responseFormat) => {
        const response = responseFormat === 'html'
            ? new Response('<form>Login</form>', { headers: { 'Content-Type': 'text/html' } })
            : Response.json({ status: 'OK', location: '/image.png' });
        Object.defineProperty(response, 'redirected', { value: true });
        fetch.mockResolvedValueOnce(response);

        expect(await adminRequest({ url: '/admin/api/action', responseFormat })).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
    });

    it.each([
        ['envelope', 'null', 'application/json'],
        ['envelope', '[]', 'application/json'],
        ['envelope', '{"status":null}', 'application/json'],
        ['envelope', '{"msg":{}}', 'application/json'],
        ['envelope', '{"errors":{"file":"Invalid"}}', 'application/json'],
        ['json', '{invalid', 'application/json'],
        ['json', 'null', 'application/json'],
        ['json', '"unexpected"', 'application/json'],
        ['json', '', 'application/json'],
        ['json', '<html>Login</html>', 'text/html'],
        ['html', '<!DOCTYPE html><html><body>Login</body></html>', 'text/html'],
        ['html', '<body>Login</body>', 'text/html'],
        ['html', '{"message":"Unauthenticated"}', 'application/json'],
        ['html', '<li>Image</li>', 'text/plain'],
    ])('rejects an unexpected %s response: %s', async (responseFormat, body, contentType) => {
        fetch.mockResolvedValueOnce(new Response(body, { headers: { 'Content-Type': contentType } }));

        expect(await adminRequest({ url: '/admin/api/action', responseFormat })).toEqual({ ok: false, message: 'Something went wrong', data: null });
        expect(notifyError.mock.calls).toEqual([['Something went wrong']]);
    });
});
