import { readFileSync } from 'node:fs';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, defineComponent, h, nextTick, reactive } from 'vue';
import BaseForm from './BaseForm.vue';

const { modalStore } = vi.hoisted(() => ({ modalStore: {} }));
vi.mock('../../admin/store/useModalViewStore.js', () => ({ useModalViewStore: () => modalStore.store }));
vi.mock('./ModalMenu/ModalMenu.vue', () => ({ default: defineComponent({ setup: () => () => null }) }));
vi.mock('@ckeditor/ckeditor5-build-classic', () => ({ default: {} }));
vi.mock('../../admin/admin-request', () => ({ confirmAdminAction: () => Promise.resolve(modalStore.confirmed) }));
vi.mock('vue-i18n', async (importOriginal) => ({ ...await importOriginal(), useI18n: () => ({ t: (key) => key }) }));
vi.mock('../admin/AdminFileUpload.vue', () => ({
	default: defineComponent({
		props: { id: { type: String, required: true } },
		emits: ['uploaded'],
		setup(props, { emit }) {
			return () => h('button', { id: props.id, type: 'button',
				onClick: () => emit('uploaded', modalStore.response.data.file_name, modalStore.response) }, 'Upload');
		},
	}),
}));

let app;
afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
});

const formSource = readFileSync('resources/js/components/BaseComponent/ModalForm/ModalPasswordField.vue', 'utf8');
const passwordSource = readFileSync('resources/js/components/BaseComponent/BasePassword.vue', 'utf8');

describe('BaseForm password field', () => {
	it('marks both password fields as required only while creating', () => {
		const requiredBinding = ':required="modalStore.state.mode === \'create\'"';

		expect(formSource.split(requiredBinding)).toHaveLength(3);
	});

	it('keeps the password manager from filling the modal like a login form', () => {
		expect(formSource.split('autocomplete="new-password"')).toHaveLength(3);
	});

	it('exposes the required state to the browser and assistive technology', () => {
		expect(passwordSource).toContain(':required="required"');
		expect(passwordSource).toContain(':aria-required="required"');
	});
});

describe('BaseForm upload field', () => {
	it('clears only the uploaded field error after a successful upload', async () => {
		modalStore.response = { status: 'OK', data: { file_name: 'stored.png', url: '/media/images/new-folder/stored.png' } };
		modalStore.store = reactive({
			state: {
				config: {
					image: { type: 'fileupload', label: 'Image', mediaType: 'Img', media_url: '/media/images' },
					title: { type: 'string', label: 'Title' },
				},
				model: 'Social', tab: 'content', processing: false, userLocale: 'en', locale: 'en', locales: [],
			},
			form: { item: { image: 'original.png', title: '' }, errors: { image: 'Previous invalid image', title: 'Title is required' }, uploadedFileUrls: {} },
		});
		document.body.innerHTML = '<div id="form"></div>';
		app = createApp(BaseForm);
		// eslint-disable-next-line vue/multi-word-component-names, vue/component-definition-name-casing -- Matches the CKEditor plugin's registration.
		app.component('ckeditor', () => null);
		app.mount('#form');
		expect(document.getElementById('modal_upload_image-validation-error').textContent).toContain('Previous invalid image');

		document.getElementById('modal_upload_image').click();
		await nextTick();

		expect(modalStore.store.form.item.image).toBe('stored.png');
		expect(document.getElementById('modal_upload_image-validation-error')).toBeNull();
		expect(modalStore.store.form.errors.title).toBe('Title is required');
		expect(document.body.textContent).toContain('Title is required');
	});

	it.each([
		['Img', 'stored.png', '/media/images/new-folder/stored.png', 'tab change'],
		['Doc', 'stored.pdf', '/media/docs/new-folder/stored.pdf', 'tab change'],
		['Img', 'stored.png', '/media/images/new-folder/stored.png', 'validation failure'],
		['Doc', 'stored.pdf', '/media/docs/new-folder/stored.pdf', 'validation failure'],
	])('preserves the %s preview for %s (%s) after %s', async (mediaType, filename, url, transition) => {
		modalStore.response = { status: 'OK', data: { file_name: filename, url } };
		mountForm({
			file: { type: 'fileupload', label: 'File', mediaType, media_url: '/media/images/placeholder.png' },
			title: { type: 'string', label: 'Title' },
			seo_title: { type: 'seo_string', label: 'SEO title', max: 65, section: 'seo' },
		}, { file: '', title: '', seo_title: '' });
		document.getElementById('modal_upload_file').click();
		await nextTick();

		if (transition === 'tab change') {
			modalStore.store.state.tab = 'seo';
			await nextTick();
			modalStore.store.state.tab = 'content';
		} else {
			modalStore.store.state.processing = true;
			await nextTick();
			modalStore.store.form.errors.title = 'Title is required';
			modalStore.store.state.processing = false;
		}
		await nextTick();

		const preview = document.querySelector(mediaType === 'Img' ? '.media-field img' : '.media-field a');
		expect(preview.getAttribute(mediaType === 'Img' ? 'src' : 'href')).toBe(url);
		expect(modalStore.store.form.item.file).toBe(filename);
		if (transition === 'validation failure') {
			expect(document.body.textContent).toContain('Title is required');
		}
	});

});

function mountForm(config, item, state = {}) {
	modalStore.store = reactive({
		state: { config, model: 'Social', tab: 'content', processing: false, userLocale: 'en', locale: 'en', locales: ['it'], ...state },
		form: { item, errors: {}, uploadedFileUrls: {} },
	});
	document.body.innerHTML = '<div id="form"></div>';
	app = createApp(BaseForm);
	app.config.globalProperties.$t = (key) => key;
	// eslint-disable-next-line vue/multi-word-component-names, vue/component-definition-name-casing -- Matches the CKEditor plugin's registration.
	app.component('ckeditor', () => null);
	app.mount('#form');
}

describe('BaseForm tabs', () => {
	const config = {
		title: { type: 'string', label: 'Title' },
		seo_title: { type: 'seo_string', label: 'Seo title', max: 65, section: 'seo' },
	};

	it.each([
		['content', 'Title', 'Seo title'],
		['seo', 'Seo title', 'Title'],
	])('shows only the fields of the %s tab', (tab, shown, hidden) => {
		mountForm(config, { title: '', seo_title: '' }, { tab });

		const labels = [...document.querySelectorAll('label')].map((label) => label.textContent.trim());
		expect(labels.some((label) => label.startsWith(shown))).toBe(true);
		expect(labels.some((label) => label.startsWith(hidden))).toBe(false);
	});

	it('keeps in the content tab a field whose context names no tab of the section', () => {
		mountForm({ ...config, published: { type: 'string', label: 'Published', context: 'check_boxes' } }, { title: '', seo_title: '', published: '' }, { modalConfig: { showSeo: true } });

		const labels = [...document.querySelectorAll('label')].map((label) => label.textContent.trim());
		expect(labels.some((label) => label.startsWith('Published'))).toBe(true);
		expect(labels.some((label) => label.startsWith('Title'))).toBe(true);
	});
});

describe('BaseForm translatable field', () => {
	it.each([
		['en', 'Base title'],
		['it', 'Titolo'],
	])('binds the %s locale to its own value', async (locale, expected) => {
		mountForm({ title: { type: 'string', label: 'Title', translatable: true } }, { title: 'Base title', title_it: 'Titolo' }, { locale });
		await nextTick();

		const inputs = [...document.querySelectorAll('#editForm input')];
		expect(inputs.map((input) => input.value)).toEqual([expected]);
	});
});

describe('BaseForm multiple relation field', () => {
	it('adds a picked option to the item and drops a removed tag', async () => {
		mountForm({
			tags: { type: 'relation', label: 'Tags', multiple: 1, options: [{ value: 1, label: 'News' }, { value: 2, label: 'Sport' }] },
		}, { tags: [1] });
		await nextTick();
		expect([...document.querySelectorAll('[data-slot="multiselect-tag"]')].map((tag) => tag.textContent.trim())).toEqual(['News']);

		document.getElementById('tags').click();
		await vi.waitFor(() => expect(document.querySelector('[data-slot="multiselect-option"]')).not.toBeNull());
		[...document.querySelectorAll('[data-slot="multiselect-option"]')].find((option) => option.textContent.trim() === 'Sport').click();
		await nextTick();
		expect(modalStore.store.form.item.tags).toEqual([1, 2]);

		document.querySelector('[data-remove]').click();
		await nextTick();
		expect(modalStore.store.form.item.tags).toEqual([2]);
	});
});
