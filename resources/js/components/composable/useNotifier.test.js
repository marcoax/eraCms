import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

const toast = vi.hoisted(() => Object.assign(vi.fn(), {
	success: vi.fn(),
	error: vi.fn(),
	info: vi.fn(),
	warning: vi.fn(),
}));

vi.mock('vue-sonner', () => ({ toast, Toaster: { render: () => null } }));
vi.mock('vue-sonner/style.css', () => ({}));

/** `useNotifier` mounts its host once per module, so every test gets a fresh module and a clean body. */
const loadNotifier = () => import('./useNotifier');

const dialogElement = () => document.body.querySelector('[role="alertdialog"]');
const buttonLabelled = (label) => [...document.body.querySelectorAll('button')].find((button) => button.textContent.trim() === label);

beforeEach(() => {
	vi.resetModules();
});

afterEach(() => {
	document.body.innerHTML = '';
	vi.clearAllMocks();
});

describe('apiNotifier error messages', () => {
	it('prefers the message the api sent back', async () => {
		const { apiNotifier } = await loadNotifier();

		apiNotifier({ response: { data: { message: 'Sezione non trovata' } } }, 'error');

		expect(toast.error).toHaveBeenCalledWith('Sezione non trovata');
	});

	it('falls back to the error message when the request never reached the api', async () => {
		const { apiNotifier } = await loadNotifier();

		apiNotifier(new Error('Network Error'), 'error');

		expect(toast.error).toHaveBeenCalledWith('Network Error');
	});

	it('skips an empty api message rather than showing a blank toast', async () => {
		const { apiNotifier } = await loadNotifier();

		apiNotifier({ response: { data: { message: '' } }, message: 'Request failed' }, 'error');

		expect(toast.error).toHaveBeenCalledWith('Request failed');
	});

	it('still accepts a plain string', async () => {
		const { apiNotifier } = await loadNotifier();

		apiNotifier('Qualcosa è andato storto', 'error');

		expect(toast.error).toHaveBeenCalledWith('Qualcosa è andato storto');
	});

	it('toasts a success for any other type', async () => {
		const { apiNotifier } = await loadNotifier();

		apiNotifier('Salvato', 'success');

		expect(toast.success).toHaveBeenCalledWith('Salvato');
	});
});

describe('toasts', () => {
	it('shows the message from a raw error object', async () => {
		const { notifyError } = await loadNotifier();

		notifyError(new Error('Request failed'));

		expect(toast.error).toHaveBeenCalledWith('Request failed');
	});

	it('uses the type carried by a {type, text} message', async () => {
		const { notify } = await loadNotifier();

		notify({ type: 'warning', text: 'Attenzione' });

		expect(toast.warning).toHaveBeenCalledWith('Attenzione');
	});

	it('falls back to a plain toast for a type sonner does not know', async () => {
		const { notify } = await loadNotifier();

		notify('Domanda', 'question');

		expect(toast).toHaveBeenCalledWith('Domanda');
	});
});

describe('notifyConfirm', () => {
	it('resolves isConfirmed when the operator accepts', async () => {
		const { notifyConfirm } = await loadNotifier();

		const answer = notifyConfirm('Eliminare?', '<b>Sicuro</b>', 'Sì', 'No');
		await nextTick();

		expect(dialogElement().textContent).toContain('Eliminare?');
		expect(dialogElement().querySelector('b').textContent).toBe('Sicuro');
		expect(buttonLabelled('Sì').classList).toContain('btn-primary');
		buttonLabelled('Sì').click();

		await expect(answer).resolves.toMatchObject({ isConfirmed: true, isDismissed: false });
	});

	it('shows plain text as text and styles a destructive confirmation as a danger', async () => {
		const { notifyConfirm } = await loadNotifier();

		notifyConfirm('Elimina elemento', '', 'Elimina', 'Annulla', { text: 'Eliminare «<b>Uno</b>»?', destructive: true });
		await nextTick();

		expect(dialogElement().textContent).toContain('Eliminare «<b>Uno</b>»?');
		expect(dialogElement().querySelector('b')).toBeNull();
		expect(buttonLabelled('Elimina').classList).toContain('btn-danger');
	});

	it('resolves not confirmed when the operator cancels', async () => {
		const { notifyConfirm } = await loadNotifier();

		const answer = notifyConfirm('Eliminare?', '', 'Sì', 'No');
		await nextTick();
		buttonLabelled('No').click();

		await expect(answer).resolves.toMatchObject({ isConfirmed: false, isDismissed: true });
	});

	it('resolves not confirmed when the dialog is dismissed with Escape', async () => {
		const { notifyConfirm } = await loadNotifier();

		const answer = notifyConfirm('Eliminare?', '', 'Sì', 'No');
		await nextTick();
		dialogElement().dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

		await expect(answer).resolves.toMatchObject({ isConfirmed: false });
	});

	it('dismisses a pending dialog when a newer one opens', async () => {
		const { notifyConfirm } = await loadNotifier();

		const first = notifyConfirm('Primo', '', 'Sì', 'No');
		await nextTick();
		const second = notifyConfirm('Secondo', '', 'Sì', 'No');
		await nextTick();

		await expect(first).resolves.toMatchObject({ isConfirmed: false });
		buttonLabelled('Sì').click();
		await expect(second).resolves.toMatchObject({ isConfirmed: true });
	});
});

describe('notifyAlert', () => {
	it('clears the previous confirmation title and labels the alert with its message', async () => {
		const { notifyAlert, notifyConfirm } = await loadNotifier();
		const answer = notifyConfirm('Remove coupon?', '', 'Yes', 'No');
		await nextTick();
		buttonLabelled('No').click();
		await answer;

		notifyAlert('Privacy warning', 'error', 'Close');
		await nextTick();

		const element = dialogElement();
		expect(element.textContent).not.toContain('Remove coupon?');
		const title = document.getElementById(element.getAttribute('aria-labelledby'));
		expect(title.textContent).toBe('Privacy warning');
		expect(title.classList.contains('sr-only')).toBe(true);
	});

	it('shows the message from a raw error object', async () => {
		const { notifyAlert } = await loadNotifier();

		notifyAlert(new Error('Network Error'), 'error', 'Close');
		await nextTick();

		expect(dialogElement().textContent).toContain('Network Error');
	});

	it('shows the message as plain text with a single close button', async () => {
		const { notifyAlert } = await loadNotifier();

		notifyAlert('<img src=x>', 'error', 'Chiudi');
		await nextTick();

		expect(dialogElement().textContent).toContain('<img src=x>');
		expect(dialogElement().querySelector('img')).toBeNull();
		expect(dialogElement().querySelectorAll('button')).toHaveLength(1);
		expect(buttonLabelled('Chiudi').classList).toContain('btn-outline');
		expect(buttonLabelled('Chiudi').classList).not.toContain('btn-danger');

		buttonLabelled('Chiudi').click();

		await vi.waitFor(() => expect(dialogElement()).toBeNull());
	});
});
