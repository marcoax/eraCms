import { beforeAll, beforeEach, describe, expect, it } from 'vitest';
import { initAlertDismiss } from './alertDismiss';

/**
 * Mirrors the markup `x-ui.alert` renders: a dismissible alert with its close
 * button, and a plain one without.
 */
function renderAlerts() {
	document.body.innerHTML = `
		<div id="dismissible" class="alert alert-success alert-dismissible" role="alert">
			<button type="button" class="btn-close" data-alert-dismiss aria-label="Close"></button>
			<p id="message">Saved</p>
		</div>
		<div id="plain" class="alert alert-info" role="alert">Info</div>
	`;
}

beforeAll(() => {
	initAlertDismiss();
});

beforeEach(() => {
	renderAlerts();
});

describe('closing an alert', () => {
	it('removes the alert when its close button is clicked', () => {
		document.querySelector('[data-alert-dismiss]').click();

		expect(document.getElementById('dismissible')).toBeNull();
	});

	it('leaves the other alerts on the page', () => {
		document.querySelector('[data-alert-dismiss]').click();

		expect(document.getElementById('plain')).not.toBeNull();
	});

	it('keeps the alert when a click lands on its content', () => {
		document.getElementById('message').click();

		expect(document.getElementById('dismissible')).not.toBeNull();
	});

	it('closes an alert rendered after the listener was registered', () => {
		document.body.insertAdjacentHTML(
			'beforeend',
			'<div id="late" class="alert alert-danger alert-dismissible"><button type="button" data-alert-dismiss></button></div>'
		);

		document.querySelector('#late [data-alert-dismiss]').click();

		expect(document.getElementById('late')).toBeNull();
	});
});
