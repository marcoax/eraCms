import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { initOverlayMenu } from './overlayMenu';

/**
 * Mirrors the fullscreen navigation: the overlay rendered before the bar,
 * with a close button, a plain link and two parents whose openers show their
 * sub-menus; the bar holds the toggle.
 */
function renderFullscreenMenu() {
	document.body.innerHTML = `
		<div id="app">
			<div id="overlay-menu" hidden>
				<button id="close-button" type="button" data-overlay-menu-close aria-label="Close">x</button>
				<ul>
					<li><a id="plain-link" href="/about">About</a></li>
					<li>
						<a href="/products">Products</a>
						<button id="products-opener" class="overlay-dropdown-opener" type="button" aria-controls="overlay_sub_products" aria-expanded="false">+</button>
						<ul id="overlay_sub_products" hidden><li><a href="/products/one">One</a></li></ul>
					</li>
					<li>
						<a href="/projects">Projects</a>
						<button id="projects-opener" class="overlay-dropdown-opener" type="button" aria-controls="overlay_sub_projects" aria-expanded="true">-</button>
						<ul id="overlay_sub_projects"><li><a id="last-link" href="/projects/one">One</a></li></ul>
					</li>
				</ul>
			</div>
			<nav id="main-bar">
				<button id="overlay-menu-toggle" type="button" aria-controls="overlay-menu" aria-expanded="false">Menu</button>
			</nav>
			<main id="page">Page</main>
		</div>
	`;
}

const element = (id) => document.getElementById(id);
const overlay = () => element('overlay-menu');
const toggle = () => element('overlay-menu-toggle');

function pressKey(key, options = {}) {
	const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...options });
	document.dispatchEvent(event);

	return event;
}

beforeEach(() => {
	renderFullscreenMenu();
	initOverlayMenu();
});

describe('opening and closing', () => {
	it('opens on the toggle, reports it through aria-expanded and focuses the close button', () => {
		toggle().click();

		expect(overlay().hidden).toBe(false);
		expect(toggle().getAttribute('aria-expanded')).toBe('true');
		expect(document.activeElement).toBe(element('close-button'));
	});

	it('closes from the close button and gives focus back to the toggle', () => {
		toggle().click();
		element('close-button').click();

		expect(overlay().hidden).toBe(true);
		expect(toggle().getAttribute('aria-expanded')).toBe('false');
		expect(document.activeElement).toBe(toggle());
	});

	it('closes on Escape and gives focus back to the toggle', () => {
		toggle().click();
		element('plain-link').focus();

		pressKey('Escape');

		expect(overlay().hidden).toBe(true);
		expect(document.activeElement).toBe(toggle());
	});

	it('hides the rest of the page from assistive technology while open', () => {
		toggle().click();
		expect(element('main-bar').hasAttribute('inert')).toBe(true);
		expect(element('page').hasAttribute('inert')).toBe(true);

		element('close-button').click();
		expect(element('main-bar').hasAttribute('inert')).toBe(false);
		expect(element('page').hasAttribute('inert')).toBe(false);
	});
});

describe('focus stays inside the open overlay', () => {
	it('wraps from the last focusable element back to the close button', () => {
		toggle().click();
		element('last-link').focus();

		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(true);
		expect(document.activeElement).toBe(element('close-button'));
	});

	it('wraps backwards from the close button to the last focusable element', () => {
		toggle().click();

		pressKey('Tab', { shiftKey: true });

		expect(document.activeElement).toBe(element('last-link'));
	});
});

describe('in a browser, the cycle follows what is rendered rather than the markup', () => {
	// happy-dom has no layout and no checkVisibility(), so a real browser at a
	// desktop width is emulated: the `md:hidden` link is display:none there and
	// must not count as the last stop of the cycle.
	beforeEach(() => {
		overlay().insertAdjacentHTML('beforeend', '<a id="phone-only-link" class="md:hidden" href="/it">IT</a>');
		Element.prototype.checkVisibility = function () {
			return this.closest('[hidden]') === null && this.closest('.md\\:hidden') === null;
		};
	});

	afterEach(() => {
		delete Element.prototype.checkVisibility;
	});

	it('wraps from the last rendered link, skipping one hidden by the stylesheet', () => {
		toggle().click();
		element('last-link').focus();

		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(true);
		expect(document.activeElement).toBe(element('close-button'));
	});

	it('wraps backwards onto the last rendered link', () => {
		toggle().click();

		pressKey('Tab', { shiftKey: true });

		expect(document.activeElement).toBe(element('last-link'));
	});
});

describe('sub-menus', () => {
	it('opens a sub-menu on its opener and closes the one already open', () => {
		element('products-opener').click();

		expect(element('overlay_sub_products').hidden).toBe(false);
		expect(element('products-opener').getAttribute('aria-expanded')).toBe('true');
		expect(element('overlay_sub_projects').hidden).toBe(true);
		expect(element('projects-opener').getAttribute('aria-expanded')).toBe('false');
	});

	it('closes an open sub-menu on a second press of its opener', () => {
		element('projects-opener').click();

		expect(element('overlay_sub_projects').hidden).toBe(true);
		expect(element('projects-opener').getAttribute('aria-expanded')).toBe('false');
	});
});
