import { beforeAll, beforeEach, describe, expect, it } from 'vitest';
import { initSubmitLoading } from './submitLoading';

function submit(form) {
	const event = new Event('submit', { bubbles: true, cancelable: true });

	form.dispatchEvent(event);
	return event;
}

beforeAll(() => {
	initSubmitLoading();
});

beforeEach(() => {
	document.body.innerHTML = `
		<form id="loading" data-submit-loading><button type="submit">Sign in</button></form>
		<form id="plain"><button type="submit">Save</button></form>
	`;
});

describe('submitting a loading form', () => {
	it('disables its submit button', () => {
		submit(document.getElementById('loading'));

		expect(document.querySelector('#loading button').disabled).toBe(true);
	});

	it('leaves forms without the attribute alone', () => {
		submit(document.getElementById('plain'));

		expect(document.querySelector('#plain button').disabled).toBe(false);
	});

	it('keeps the button usable when another handler cancels the submit', () => {
		const form = document.getElementById('loading');

		form.addEventListener('submit', (event) => event.preventDefault());
		submit(form);

		expect(form.querySelector('button').disabled).toBe(false);
	});

	it('re-enables the button when the page comes back from the back/forward cache', () => {
		submit(document.getElementById('loading'));
		window.dispatchEvent(Object.assign(new Event('pageshow'), { persisted: true }));

		expect(document.querySelector('#loading button').disabled).toBe(false);
	});
});
