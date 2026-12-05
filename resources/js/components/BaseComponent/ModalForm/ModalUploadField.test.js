import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick, reactive } from 'vue';
import ModalUploadField from './ModalUploadField.vue';

const { modalStore } = vi.hoisted(() => ({ modalStore: {} }));
vi.mock('../../../admin/store/useModalViewStore.js', () => ({ useModalViewStore: () => modalStore.store }));
vi.mock('../../../admin/admin-request', () => ({ confirmAdminAction: () => Promise.resolve(modalStore.confirmed) }));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: (key) => key }) }));
vi.mock('../../admin/AdminFileUpload.vue', () => ({
	default: defineComponent({
		props: { id: { type: String, required: true }, context: { type: Object, default: () => ({}) } },
		emits: ['uploaded'],
		setup(props, { emit }) {
			return () => h('button', { id: props.id, type: 'button', 'data-context': JSON.stringify(props.context),
				onClick: () => emit('uploaded', modalStore.response.data.file_name, modalStore.response) }, 'Upload');
		},
	}),
}));

let app;
afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
});

function mountField(name, element, item) {
	modalStore.store = reactive({ state: { model: 'Social', section: 'socials' }, form: { item, errors: {}, uploadedFileUrls: {} } });
	document.body.innerHTML = '<div id="field"></div>';
	app = createApp(ModalUploadField, { name, element });
	app.mount('#field');
}

describe('ModalUploadField', () => {
	it.each([
		['Img', 'stored.png', '/media/images/new-folder/stored.png'],
		['Doc', 'stored.pdf', '/media/docs/new-folder/stored.pdf'],
	])('uses the upload response URL for a new %s file when the folder was initially missing', async (mediaType, filename, url) => {
		modalStore.response = { status: 'OK', data: { file_name: filename, url } };
		mountField('file', { type: 'fileupload', label: 'File', mediaType, media_url: '/media/images/placeholder.png' }, { file: '' });

		document.getElementById('modal_upload_file').click();
		await nextTick();

		const preview = document.querySelector(mediaType === 'Img' ? '.media-field img' : '.media-field a');
		expect(preview.getAttribute(mediaType === 'Img' ? 'src' : 'href')).toBe(url);
		expect(modalStore.store.form.item.file).toBe(filename);
	});

	it.each([
		[{ id: 9, image: '' }, '9'],
		[{ image: '' }, ''],
	])('uploads to the modal record under the modal section (%j)', (item, recordId) => {
		mountField('image', { type: 'fileupload', label: 'Image', mediaType: 'Img', media_url: '/media/images' }, item);

		expect(JSON.parse(document.getElementById('modal_upload_image').dataset.context))
			.toEqual({ model: 'Social', key: 'image', section: 'socials', recordId });
	});

	it.each([
		['Img', 'original.png', '/media/images/existing', 'img', 'src'],
		['Doc', 'original.pdf', '/media/docs/existing', 'a', 'href'],
	])('shows a saved %s file from the configured media folder on reopening', (mediaType, filename, mediaUrl, selector, attribute) => {
		mountField('file', { type: 'fileupload', label: 'File', mediaType, media_url: mediaUrl }, { file: filename });

		expect(document.querySelector(`.media-field ${selector}`).getAttribute(attribute)).toBe(`${mediaUrl}/${filename}`);
	});

	it.each([
		[false, 'original.png'],
		[true, ''],
	])('clears the saved file only when the operator confirms (%s)', async (confirmed, expected) => {
		modalStore.confirmed = confirmed;
		mountField('image', { type: 'fileupload', label: 'Image', mediaType: 'Img', media_url: '/media/images' }, { image: 'original.png' });

		document.querySelector('[data-clear-file]').click();
		await new Promise((resolve) => setTimeout(resolve));

		expect(modalStore.store.form.item.image).toBe(expected);
	});
});
