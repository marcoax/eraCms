import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick } from 'vue';
import BasePassword from './BasePassword.vue';

let app;
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

function mountPassword(props = {}) {
	const form = document.createElement('form');

	document.body.append(form);
	app = createApp(BasePassword, props);
	app.mount(form);
	return form;
}

it('submits the typed password unchanged after showing and hiding it without v-model', async () => {
	const form = mountPassword({ name: 'password', id: 'login-password', clearable: false, autocomplete: 'current-password' });
	const input = form.querySelector('input');

	input.value = 'Secret@123';
	input.dispatchEvent(new Event('input', { bubbles: true }));
	form.querySelector('button').click();
	await nextTick();
	expect(input.type).toBe('text');
	expect(form.querySelector('button').getAttribute('aria-pressed')).toBe('true');
	expect(new FormData(form).get('password')).toBe('Secret@123');
	expect(input.id).toBe('login-password');
	expect(input.autocomplete).toBe('current-password');
	expect(form.querySelector('.fa-eraser')).toBeNull();
	expect(form.querySelector('.fa-eye')).toBeNull();

	form.querySelector('button').click();
	await nextTick();
	expect(input.type).toBe('password');
	expect(new FormData(form).get('password')).toBe('Secret@123');
});

it('retains modal defaults and clears the displayed value and model', async () => {
	let value;
	const form = mountPassword({ modelValue: 'Existing@123', 'onUpdate:modelValue': updated => { value = updated; } });

	expect(form.querySelector('input').autocomplete).toBe('off');
	form.querySelector('.fa-eraser').click();
	await nextTick();
	expect(form.querySelector('input').value).toBe('');
	expect(value).toBe('');
});

it('associates the server error with the native field and focuses it after mount', async () => {
	const form = mountPassword({ id: 'password', label: 'Password', required: true, autofocus: '', error: 'The password is required.' });
	const input = form.querySelector('input');

	await nextTick();
	expect(document.activeElement).toBe(input);
	expect(input.required).toBe(true);
	expect(input.getAttribute('aria-required')).toBe('true');
	expect(input.getAttribute('aria-invalid')).toBe('true');
	expect(document.getElementById(input.getAttribute('aria-describedby')).textContent).toContain('The password is required.');
	expect(form.querySelector('button').getAttribute('aria-label')).toBe('Password');
	expect(form.querySelector('label').htmlFor).toBe(input.id);
});

it('keeps a password manager value when showing the password before any input event', async () => {
	const form = mountPassword({ name: 'password', clearable: false });
	const input = form.querySelector('input');

	input.value = 'Autofilled@123';
	form.querySelector('button').click();
	await nextTick();
	expect(new FormData(form).get('password')).toBe('Autofilled@123');
});
