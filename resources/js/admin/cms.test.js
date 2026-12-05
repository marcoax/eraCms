import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initEditPage } from './cms';
import i18n from './i18n/i18n';
import { notifyConfirm, notifyError } from '../components/composable/useNotifier';

vi.mock('../components/composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn(), notifyConfirm: vi.fn() }));

let controller;
beforeEach(() => {
    i18n.global.locale.value = 'en';
    controller = new AbortController();
    window._ADMIN_SERVER_PATH = '/admin';
    window._CURMODEL = 'Article';
    window.tinymce = { init: vi.fn() };
    window.fetch = vi.fn(async () => Response.json({ msg: 'Deleted' }));
    notifyConfirm.mockResolvedValue({ isConfirmed: true });
    document.head.innerHTML = '<meta name="csrf-token" content="token">';
    document.body.innerHTML = '';
    history.replaceState(null, '', '/edit');
    vi.clearAllMocks();
});

afterEach(() => { controller.abort(); document.body.innerHTML = ''; });

it('activates TinyMCE, file focus and image selection from an edit marker', () => {
    document.body.innerHTML = `<div data-admin-edit></div>
        <textarea class="wysiwyg"></textarea><div class="form-file"><input type="file"></div>
        <input id="cover_id"><a data-image-relation="cover_id" data-image-id="4"></a>`;
    initEditPage(controller.signal);

    expect(window.tinymce.init).toHaveBeenCalledWith(expect.objectContaining({ images_upload_url: '/admin/api/upload-media-tinymce' }));
    document.querySelector('input[type="file"]').dispatchEvent(new FocusEvent('focus'));
    expect(document.querySelector('input[type="file"]').classList.contains('has-focus')).toBe(true);
    document.querySelector('[data-image-relation]').click();
    expect(document.getElementById('cover_id').value).toBe('4');
});

it('protects the shared edit form after TinyMCE normalization and tracks iframe edits', async () => {
    document.body.innerHTML = '<form id="edit-form" data-admin-edit><textarea class="wysiwyg" name="description">Raw</textarea></form>';
    const textarea = document.querySelector('textarea');
    let resolveEditors;
    window.tinymce.init.mockReturnValue(new Promise(resolve => { resolveEditors = resolve; }));
    let content = '<p>Raw</p>';
    window.tinymce.triggerSave = () => { textarea.value = content; };
    const blocked = () => {
        const event = new Event('beforeunload', { cancelable: true });
        window.dispatchEvent(event);
        return event.defaultPrevented;
    };
    const initializing = initEditPage(controller.signal);
    textarea.dispatchEvent(new Event('admin-editor-ready', { bubbles: true }));
    resolveEditors();
    await initializing;
    expect(blocked()).toBe(false);

    content = '<p>Edited</p>';
    textarea.dispatchEvent(new Event('admin-editor-input', { bubbles: true }));
    await vi.waitFor(() => expect(blocked()).toBe(true));

    content = '<p>Raw</p>';
    textarea.dispatchEvent(new Event('admin-editor-input', { bubbles: true }));
    await vi.waitFor(() => expect(blocked()).toBe(false));
});

it.each(['ready', 'failed'])('protects an initialized editor while another is pending and after it is %s', async (outcome) => {
    document.body.innerHTML = `<form id="edit-form" data-admin-edit><input name="title" value="Chair">
        <textarea class="wysiwyg" name="description">Raw</textarea>
        <textarea class="wysiwyg" name="description_en">Other</textarea></form>`;
    const form = document.querySelector('form');
    let resolveEditors;
    let rejectEditors;
    window.tinymce.init.mockReturnValue(new Promise((resolve, reject) => {
        resolveEditors = resolve;
        rejectEditors = reject;
    }));
    const blocked = () => {
        const event = new Event('beforeunload', { cancelable: true });
        window.dispatchEvent(event);
        return event.defaultPrevented;
    };
    const initializing = initEditPage(controller.signal);
    const editors = Array.from(form.querySelectorAll('textarea'), textarea => {
        const handlers = {};
        const editor = {
            initialized: false,
            content: textarea.value,
            on: (events, handler) => events.split(' ').forEach(name => { handlers[name] = handler; }),
            getElement: () => textarea,
            getDoc: () => null,
            save: () => { if (editor.initialized) textarea.value = editor.content; },
        };
        window.tinymce.init.mock.calls[0][0].setup(editor);
        return { editor, handlers };
    });
    window.tinymce.triggerSave = () => editors.forEach(({ editor }) => editor.save());
    const initialize = (index, content) => {
        editors[index].editor.content = content;
        editors[index].editor.initialized = true;
        editors[index].handlers.init();
    };

    form.elements.title.value = 'Table';
    form.elements.title.dispatchEvent(new Event('input', { bubbles: true }));
    expect(blocked()).toBe(true);
    initialize(0, '<p>Raw</p>');
    expect(blocked()).toBe(true);
    form.elements.title.value = 'Chair';
    form.elements.title.dispatchEvent(new Event('input', { bubbles: true }));
    expect(blocked()).toBe(false);

    editors[0].editor.content = '<p>Edited</p>';
    editors[0].handlers.input();
    expect(blocked()).toBe(true);

    if (outcome === 'ready') {
        initialize(1, '<p>Other</p>');
        expect(blocked()).toBe(true);
        resolveEditors();
    } else {
        rejectEditors(new Error('Second editor unavailable'));
    }
    await initializing;
    expect(blocked()).toBe(true);

    editors[0].editor.content = '<p>Raw</p>';
    editors[0].handlers.input();
    expect(blocked()).toBe(false);
    if (outcome === 'failed') {
        form.elements.description_en.value = 'Edited fallback';
        form.elements.description_en.dispatchEvent(new Event('input', { bubbles: true }));
        expect(blocked()).toBe(true);
    }
});

it('delegates image and block deletion from Blade markers', async () => {
    document.body.innerHTML = `<div id="box_image_7"><a id="delete-image-7" data-delete-image href="#"><span>Delete</span></a></div>
        <input name="image" value="photo.jpg">
        <div id="box_Block_3"><a id="delete_Block_3" data-delete-block data-url="/admin/api/delete/blocks/3" href="/delete"><span>Delete</span></a></div>`;
    initEditPage(controller.signal);
    document.querySelector('[data-delete-image] span').click();
    await vi.waitFor(() => expect(document.querySelector('input[name="image"]').value).toBe(''));
    document.querySelector('[data-delete-block] span').click();
    await vi.waitFor(() => expect(document.getElementById('box_Block_3')).toBeNull());
    expect(fetch).toHaveBeenCalledWith('/admin/api/delete/blocks/3', expect.objectContaining({ method: 'DELETE' }));
});

it.each(['input', 'change', 'undo', 'redo', 'SetContent'])('notifies the form when TinyMCE content changes through %s', (event) => {
    document.body.innerHTML = '<form data-admin-edit><textarea class="wysiwyg" name="description"></textarea></form>';
    initEditPage(controller.signal);
    const textarea = document.querySelector('textarea');
    const notify = vi.fn();
    textarea.form.addEventListener('admin-editor-input', notify);
    const handlers = {};
    const editor = {
        on: (events, handler) => events.split(' ').forEach(name => { handlers[name] = handler; }),
        getElement: () => textarea,
    };

    window.tinymce.init.mock.calls[0][0].setup(editor);
    handlers[event]();

    expect(notify).toHaveBeenCalledOnce();
    expect(notify.mock.calls[0][0].target).toBe(textarea);
});

describe('TinyMCE image upload callback', () => {
    let handler;
    let blobInfo;
    let success;
    let failure;

    beforeEach(() => {
        document.body.innerHTML = '<div data-admin-edit></div><textarea class="wysiwyg"></textarea>';
        initEditPage(controller.signal);
        handler = window.tinymce.init.mock.calls[0][0].images_upload_handler;
        blobInfo = { blob: () => new File(['image'], 'source.png', { type: 'image/png' }), filename: () => 'editor.png' };
        success = vi.fn();
        failure = vi.fn();
    });

    it('inserts the uploaded location after multipart succeeds with the common browser headers', async () => {
        fetch.mockResolvedValueOnce(Response.json({ location: '/media/images/tinymce/editor.png' }));

        await handler(blobInfo, success, failure);

        expect(success.mock.calls).toEqual([['/media/images/tinymce/editor.png']]);
        expect(failure).not.toHaveBeenCalled();
        expect(notifyError).not.toHaveBeenCalled();
        expect(fetch).toHaveBeenCalledWith('/admin/api/upload-media-tinymce', expect.objectContaining({
            method: 'POST',
            credentials: 'same-origin',
            redirect: 'error',
            headers: { 'X-CSRF-TOKEN': 'token', 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        }));
        const body = fetch.mock.calls[0][1].body;
        expect(body).toBeInstanceOf(FormData);
        expect([...body.keys()]).toEqual(['file', '_token']);
        expect(body.get('file').name).toBe('editor.png');
        expect(body.get('file').type).toBe('image/png');
        expect(await body.get('file').text()).toBe('image');
        expect(body.get('_token')).toBe('token');
    });

    it.each([
        ['validation refused', () => Response.json({ message: 'Invalid', errors: { file: ['The file must be a file of type: png.'] } }, { status: 422 }), 'The file must be a file of type: png.'],
        ['expired session', () => new Response('Unauthorized.', { status: 401 }), 'Something went wrong'],
        ['server failure', () => new Response('<html>Server error</html>', { status: 500 }), 'Something went wrong'],
        ['HTML login', () => new Response('<html>Login</html>', { headers: { 'Content-Type': 'text/html' } }), 'Something went wrong'],
        ['malformed JSON', () => new Response('{invalid'), 'Something went wrong'],
        ['missing location', () => Response.json({}), 'Something went wrong'],
        ['non-string location', () => Response.json({ location: 42 }), 'Something went wrong'],
        ['empty location', () => Response.json({ location: '' }), 'Something went wrong'],
        ['blank location', () => Response.json({ location: '  ' }), 'Something went wrong'],
        ['followed redirect', () => Object.assign(Response.json({ location: '/login' }), { redirected: true }), 'Something went wrong'],
    ])('ends %s with one editor error and no inserted image or duplicate notification', async (_name, response, message) => {
        fetch.mockResolvedValueOnce(response());

        await handler(blobInfo, success, failure);

        expect(failure.mock.calls).toEqual([[message]]);
        expect(success).not.toHaveBeenCalled();
        expect(notifyError).not.toHaveBeenCalled();
    });

    it('ends an offline upload with a translated editor error', async () => {
        i18n.global.locale.value = 'it';
        fetch.mockRejectedValueOnce(new TypeError('Failed to fetch'));

        await handler(blobInfo, success, failure);

        expect(failure.mock.calls).toEqual([['Si è verificato un errore.']]);
        expect(success).not.toHaveBeenCalled();
        expect(notifyError).not.toHaveBeenCalled();
    });
});
