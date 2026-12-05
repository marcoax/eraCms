import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, h, nextTick, reactive } from 'vue';
import ModalPasswordField from './ModalPasswordField.vue';

const { modalStore } = vi.hoisted(() => ({ modalStore: {} }));
vi.mock('../../../admin/store/useModalViewStore.js', () => ({ useModalViewStore: () => modalStore.store }));

let app;
afterEach(() => {
	app?.unmount();
	document.body.innerHTML = '';
});

async function mountField(element, errors = {}, mode = 'edit') {
	modalStore.store = reactive({ state: { mode }, form: { item: {}, errors } });
	document.body.innerHTML = '<div id="field"></div>';
	app = createApp({ render: () => h(ModalPasswordField, { name: 'password', element }) });
	app.mount('#field');
	await vi.dynamicImportSettled();
	await nextTick();
	await nextTick();
}

describe('ModalPasswordField', () => {
	it('renders the confirmation next to the password when the field asks for it', async () => {
		await mountField({ label: 'Password', label_confirmation: 'Confirm password', show_confirm: true });

		expect(document.querySelectorAll('input[type=password]')).toHaveLength(2);
		expect(document.querySelector('label[for="' + document.querySelectorAll('input')[1].id + '"]').textContent).toContain('Confirm password');
	});

	it('does not require the password nor its confirmation in edit mode', async () => {
		await mountField({ label: 'Password', label_confirmation: 'Confirm password', show_confirm: true, required: true });

		const inputs = [...document.querySelectorAll('input[type=password]')];
		expect(inputs).toHaveLength(2);
		expect(inputs.map((input) => input.required)).toEqual([false, false]);
	});

	it('requires the password and its confirmation in create mode', async () => {
		await mountField({ label: 'Password', label_confirmation: 'Confirm password', show_confirm: true }, {}, 'create');

		expect([...document.querySelectorAll('input[type=password]')].map((input) => input.required)).toEqual([true, true]);
	});

	it('renders only the password without show_confirm', async () => {
		await mountField({ label: 'Password', show_confirm: false });

		expect(document.querySelectorAll('input')).toHaveLength(1);
	});

	it('stores the confirmation as password_confirmation, where the server validates it', async () => {
		await mountField({ label: 'Password', label_confirmation: 'Confirm password', show_confirm: true });

		const confirmation = document.querySelectorAll('input')[1];
		confirmation.value = 'Secret@Password1';
		confirmation.dispatchEvent(new Event('input'));

		expect(modalStore.store.form.item.password_confirmation).toBe('Secret@Password1');
	});

	it('shows the validation error on the password', async () => {
		await mountField({ label: 'Password', show_confirm: true }, { password: 'The password confirmation does not match.' });

		expect(document.body.textContent).toContain('The password confirmation does not match.');
	});
});
