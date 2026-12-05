import { afterEach, beforeAll, beforeEach, describe, expect, it } from 'vitest';
import { initNavigationToggles } from './navigationToggles';
import { initSlideMenu } from './slideMenu';

/**
 * Mirrors the markup the slide navigation partial renders: the bar holds the
 * toggle plus an always-visible control, the panel is a full-screen layer with
 * a backdrop and a drawer holding the close button, the links, one collapsed
 * sub-menu and the social list. The `.hidden` rule stands in for the
 * stylesheet, below `lg`, that the browser's visibility check reads.
 */
function renderSlideMenu() {
	document.body.innerHTML = `
		<style>.hidden { display: none; }</style>
		<div id="hero"><a id="hero-link" href="/hero">Hero</a></div>
		<div id="app">
			<nav id="main-bar" class="navbar slide-menu">
				<div id="bar-row">
					<a id="cart-link" href="/cart">Cart</a>
					<button id="slide-menu-toggle" type="button" aria-controls="slide-menu-panel" aria-expanded="false">
						<span class="sr-only">Open main menu</span>
					</button>
				</div>
				<div id="slide-menu-panel" class="slide-menu-panel" hidden>
					<div id="backdrop" data-slide-menu-close></div>
					<div class="slide-menu-drawer">
						<button id="close-button" type="button" data-slide-menu-close aria-label="Close">x</button>
						<ul>
							<li><a id="first-link" href="/about">About</a></li>
							<li><a id="plain-link" href="/contact">Contact</a></li>
							<li>
								<button
									id="dd_services"
									data-dropdown-toggle="dropdownNavbar_services"
									aria-controls="dropdownNavbar_services"
									aria-expanded="false"
								>Services</button>
								<ul id="dropdownNavbar_services" class="hidden">
									<li><a id="child-link" href="/services/one">One</a></li>
								</ul>
							</li>
						</ul>
						<ul id="social-list" class="hidden lg:flex">
							<li><a id="social-link" href="/social">Social</a></li>
						</ul>
					</div>
				</div>
			</nav>
			<main id="page"><a id="page-link" href="/elsewhere">Elsewhere</a></main>
			<footer id="page-footer">Footer</footer>
		</div>
	`;
}

const toggle = () => document.getElementById('slide-menu-toggle');
const panel = () => document.getElementById('slide-menu-panel');

function pressKey(key, options = {}) {
	const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...options });
	document.dispatchEvent(event);

	return event;
}

function openPanel() {
	toggle().click();
}

function expandSubMenu() {
	const list = document.getElementById('dropdownNavbar_services');
	list.classList.remove('hidden');
	document.getElementById('dd_services').setAttribute('aria-expanded', 'true');
}

beforeEach(() => {
	renderSlideMenu();
	initSlideMenu();
});

describe('opening and closing', () => {
	it('opens on the toggle and reports it through aria-expanded', () => {
		openPanel();

		expect(toggle().getAttribute('aria-expanded')).toBe('true');
		expect(panel().hidden).toBe(false);
	});

	it('closes on a second click of the toggle', () => {
		openPanel();
		toggle().click();

		expect(toggle().getAttribute('aria-expanded')).toBe('false');
	});

	it('closes from the close button inside the drawer', () => {
		openPanel();
		document.getElementById('close-button').click();

		expect(toggle().getAttribute('aria-expanded')).toBe('false');
		expect(panel().hidden).toBe(true);
	});

	it('closes on a click on the backdrop', () => {
		openPanel();
		document.getElementById('backdrop').click();

		expect(toggle().getAttribute('aria-expanded')).toBe('false');
	});

	it('moves focus to the close button, since the drawer covers the toggle', () => {
		openPanel();

		expect(document.activeElement).toBe(document.getElementById('close-button'));
	});
});

describe('focus returns to the toggle on every close path', () => {
	it('returns focus when Escape closes the panel from a link inside it', () => {
		openPanel();
		document.getElementById('plain-link').focus();

		pressKey('Escape');

		expect(document.activeElement).toBe(toggle());
	});

	it('returns focus when the toggle itself closes the panel', () => {
		openPanel();
		document.getElementById('first-link').focus();

		toggle().click();

		expect(document.activeElement).toBe(toggle());
	});

	it('returns focus when the close button closes the panel', () => {
		openPanel();
		document.getElementById('first-link').focus();

		document.getElementById('close-button').click();

		expect(document.activeElement).toBe(toggle());
	});

	it('returns focus when a same-page link closes the panel', () => {
		openPanel();
		const link = document.getElementById('first-link');
		link.setAttribute('href', window.location.pathname + '#section');

		link.click();

		expect(toggle().getAttribute('aria-expanded')).toBe('false');
		expect(document.activeElement).toBe(toggle());
	});

	it('leaves focus alone while the panel stays open', () => {
		openPanel();
		const link = document.getElementById('first-link');
		link.focus();

		pressKey('ArrowDown');

		expect(document.activeElement).toBe(link);
	});
});

describe('focus stays inside the open drawer', () => {
	it('wraps from the last focusable element back to the close button', () => {
		openPanel();
		document.getElementById('dd_services').focus();

		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(true);
		expect(document.activeElement).toBe(document.getElementById('close-button'));
	});

	it('wraps backwards from the close button to the last focusable element', () => {
		openPanel();

		const event = pressKey('Tab', { shiftKey: true });

		expect(event.defaultPrevented).toBe(true);
		expect(document.activeElement).toBe(document.getElementById('dd_services'));
	});

	it('stays out of the way in the middle of the cycle, leaving the browser its default Tab', () => {
		openPanel();
		document.getElementById('first-link').focus();

		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(false);
	});

	it('skips the links of a collapsed sub-menu, treating its toggle as the last stop', () => {
		openPanel();
		document.getElementById('child-link').focus();

		// The collapsed child is not in the cycle, so the wrap is measured from
		// the sub-menu toggle instead — the child press falls through.
		expect(pressKey('Tab').defaultPrevented).toBe(false);

		document.getElementById('dd_services').focus();
		expect(pressKey('Tab').defaultPrevented).toBe(true);
	});

	it('counts the links an expanded sub-menu reveals, rather than the set captured at open time', () => {
		openPanel();
		expandSubMenu();

		// What used to be the last stop no longer is, and the revealed child now wraps.
		document.getElementById('dd_services').focus();
		expect(pressKey('Tab').defaultPrevented).toBe(false);

		document.getElementById('child-link').focus();
		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(true);
		expect(document.activeElement).toBe(document.getElementById('close-button'));
	});

	it('walks backwards into the revealed child too', () => {
		openPanel();
		expandSubMenu();

		pressKey('Tab', { shiftKey: true });

		expect(document.activeElement).toBe(document.getElementById('child-link'));
	});

	it('leaves Tab alone while the panel is closed', () => {
		const pageLink = document.getElementById('page-link');
		pageLink.focus();

		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(false);
		expect(document.activeElement).toBe(pageLink);
	});
});

describe('in a browser, the cycle follows what is rendered rather than the classes', () => {
	// happy-dom has no layout and no checkVisibility(), so a real browser is
	// emulated here: the drawer's social list carries `hidden lg:flex`, which is
	// display:none on a phone and visible from `lg` up, where its links have to
	// be reachable by keyboard like everything else on screen.
	beforeEach(() => {
		Element.prototype.checkVisibility = function () {
			return this.closest('[hidden]') === null && this.closest('.hidden:not(.lg\\:flex)') === null;
		};
	});

	afterEach(() => {
		delete Element.prototype.checkVisibility;
	});

	it('keeps a list shown only from lg up in the cycle', () => {
		openPanel();
		document.getElementById('social-link').focus();

		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(true);
		expect(document.activeElement).toBe(document.getElementById('close-button'));
	});

	it('still leaves a collapsed sub-menu out of it', () => {
		openPanel();
		document.getElementById('child-link').focus();

		// The collapsed child is not in the cycle, so the press falls through
		// and the wrap is measured from the social link instead.
		const event = pressKey('Tab');

		expect(event.defaultPrevented).toBe(false);
	});
});

describe('the rest of the document is hidden from assistive technology', () => {
	it('marks the siblings of the navigation as inert while open', () => {
		openPanel();

		expect(document.getElementById('page').hasAttribute('inert')).toBe(true);
		expect(document.getElementById('page-footer').hasAttribute('inert')).toBe(true);
		expect(document.getElementById('main-bar').hasAttribute('inert')).toBe(false);
		expect(document.getElementById('app').hasAttribute('inert')).toBe(false);
	});

	it('marks the bar\'s own controls inert, since they sit behind the backdrop', () => {
		openPanel();

		expect(document.getElementById('bar-row').hasAttribute('inert')).toBe(true);
		expect(panel().hasAttribute('inert')).toBe(false);
	});

	it('reaches the siblings of the bar\'s own container, which the layout renders outside #app', () => {
		openPanel();

		expect(document.getElementById('hero').hasAttribute('inert')).toBe(true);
	});

	it('restores them on close', () => {
		openPanel();
		toggle().click();

		expect(document.getElementById('page').hasAttribute('inert')).toBe(false);
		expect(document.getElementById('page-footer').hasAttribute('inert')).toBe(false);
		expect(document.getElementById('hero').hasAttribute('inert')).toBe(false);
		expect(document.getElementById('bar-row').hasAttribute('inert')).toBe(false);
	});

	it('leaves an element that was already inert marked on close', () => {
		document.getElementById('page-footer').setAttribute('inert', '');

		openPanel();
		toggle().click();

		expect(document.getElementById('page-footer').hasAttribute('inert')).toBe(true);
	});
});

describe('sub-menus are collapsed when the panel closes', () => {
	it('hides an expanded sub-menu and resets its toggle', () => {
		openPanel();
		expandSubMenu();

		toggle().click();

		expect(document.getElementById('dropdownNavbar_services').classList.contains('hidden')).toBe(true);
		expect(document.getElementById('dd_services').getAttribute('aria-expanded')).toBe('false');
	});

	it('leaves a sub-menu collapsed across a close and a reopen', () => {
		openPanel();
		expandSubMenu();
		toggle().click();

		openPanel();

		expect(document.getElementById('dropdownNavbar_services').classList.contains('hidden')).toBe(true);
	});
});

describe('Escape closes only the innermost open layer', () => {
	// The page wires the sub-menu toggles before the drawer, as support.js does.
	// Listeners stay on the document, so this block runs last in the file.
	beforeAll(() => {
		initNavigationToggles();
	});

	it('closes an expanded sub-menu first and leaves the drawer open', () => {
		openPanel();
		document.getElementById('dd_services').click();
		document.getElementById('child-link').focus();

		pressKey('Escape');

		expect(document.getElementById('dropdownNavbar_services').classList.contains('hidden')).toBe(true);
		expect(toggle().getAttribute('aria-expanded')).toBe('true');
		expect(panel().hidden).toBe(false);
		expect(document.activeElement).toBe(document.getElementById('dd_services'));
	});

	it('closes the drawer on the next Escape', () => {
		openPanel();
		document.getElementById('dd_services').click();

		pressKey('Escape');
		pressKey('Escape');

		expect(toggle().getAttribute('aria-expanded')).toBe('false');
		expect(document.activeElement).toBe(toggle());
	});
});
