import { adminServerPath } from './admin-globals';
import { adminRequest } from './admin-request';
import i18n from './i18n/i18n';
import { initEditActions, initFileFocus, initImageRelationList } from './edit-actions';
import { showFieldErrors } from './field-errors';
import { initFieldLabels, labelText } from './field-labels';
import { EDITOR_CONTENT_STYLE, followAdminTheme } from './tinymce-theme';
import { protectEditForm } from './unsaved-changes';

export function initEditPage(signal) {
    initEditActions(signal);
    const tabs = document.querySelector('[data-admin-edit]');
    if (!tabs) return;

    initFileFocus();
    initFieldLabels(signal);
    initImageRelationList();
    const form = document.getElementById('edit-form');
    if (form) showFieldErrors(form);

    let editorsReady = Promise.resolve();
    if (document.querySelector('textarea.wysiwyg')) {
        editorsReady = Promise.resolve(window.tinymce.init({
            selector: 'textarea.wysiwyg',
            plugins: [
                'advlist autolink lists link image charmap print preview anchor textcolor colorpicker',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table contextmenu paste hr pagebreak help wordcount'
            ],
            pagebreak_split_block: true,
            branding: false,
            file_picker_types: 'image',
            images_upload_url: adminServerPath() + '/api/upload-media-tinymce',
            images_upload_base_path: '/media/images/tinymce',
            convert_urls: false,
            content_style: EDITOR_CONTENT_STYLE,
            height: 200,
            toolbar: 'insertfile undo redo | styleselect | bold italic | bullist numlist outdent indent | link | code | pagebreak',
            allow_unsafe_link_target: true,
            // The editor hides its textarea: the field label names and focuses the editor instead.
            setup(editor) {
                // Notify form consumers about edits inside the iframe; values are synchronized by triggerSave when needed.
                editor.on('input change undo redo SetContent', () => {
                    editor.getElement().dispatchEvent(new Event('admin-editor-input', { bubbles: true }));
                });
                editor.on('init', () => {
                    editor.save();
                    editor.getElement().dispatchEvent(new Event('admin-editor-ready', { bubbles: true }));
                    followAdminTheme(editor);
                    const label = document.querySelector(`label[for="${editor.id}"]`);
                    if (!label) return;
                    editor.getContentAreaContainer().querySelector('iframe')?.setAttribute('title', labelText(label));
                    editor.getBody().setAttribute('aria-label', labelText(label));
                    label.addEventListener('click', () => editor.focus());
                });
            },
            async images_upload_handler(blobInfo, success, failure) {
                const formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());
                formData.append('_token', document.querySelector('meta[name="csrf-token"]')?.content ?? '');
                const result = await adminRequest({
                    url: adminServerPath() + '/api/upload-media-tinymce',
                    method: 'POST',
                    data: formData,
                    responseFormat: 'json',
                    notifyError: false,
                });
                if (result.ok && typeof result.data?.location === 'string' && result.data.location.trim()) {
                    success(result.data.location);
                } else {
                    failure(result.message || i18n.global.t('admin.message.request_failed'));
                }
            }
        }));
    }
    if (form) return protectEditForm(form, editorsReady, () => window.tinymce?.triggerSave?.(), signal);
}
