import { beforeAll, beforeEach, describe, expect, it } from 'vitest';
import { initNavigationToggles } from './navigationToggles';

/**
 * Mirrors the default navigation: a hamburger collapsing the link list on
 * phones, and a parent item whose toggle opens its dropdown.
 */
function renderDefaultMenu() {
	document.body.innerHTML = `
		<nav>
			<button id="hamburger" data-collapse-toggle="navbar-dropdown" aria-controls="navbar-dropdown" aria-expanded="false">Menu</button>
			<div id="navbar-dropdown" class="hidden">
				<ul>
					<li>
						<button id="dd_products" data-dropdown-toggle="dropdownNavbar_products" aria-controls="dropdownNavbar_products" aria-expanded="false">Products</button>
						<div id="dropdownNavbar_products" class="hidden"><a id="child-link" href="/products/one">One</a></div>
					</li>
					<li>
						<button id="dd_projects" data-dropdown-toggle="dropdownNavbar_projects" aria-controls="dropdownNavbar_projects" aria-expanded="false">Projects</button>
						<div id="dropdownNavbar_projects" class="hidden"><a href="/projects/one">One</a></div>
					</li>
				</ul>
			</div>
		</nav>
		<main id="page">Page</main>
	`;
}

const element = (id) => document.getElementById(id);
const isShown = (id) => !element(id).classList.contains('hidden');

function pressEscape() {
	document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
}

beforeAll(() => {
	initNavigationToggles();
});

beforeEach(() => {
	renderDefaultMenu();
});

describe('the hamburger', () => {
	it('shows the collapsed links and reports it through aria-expanded', () => {
		element('hamburger').click();

		expect(isShown('navbar-dropdown')).toBe(true);
		expect(element('hamburger').getAttribute('aria-expanded')).toBe('true');
	});

	it('hides them again on a second click', () => {
		element('hamburger').click();
		element('hamburger').click();

		expect(isShown('navbar-dropdown')).toBe(false);
		expect(element('hamburger').getAttribute('aria-expanded')).toBe('false');
	});

	it('closes on Escape and gives focus back to the hamburger', () => {
		element('hamburger').click();
		element('dd_products').focus();

		pressEscape();

		expect(isShown('navbar-dropdown')).toBe(false);
		expect(element('hamburger').getAttribute('aria-expanded')).toBe('false');
		expect(document.activeElement).toBe(element('hamburger'));
	});
});

describe('a dropdown', () => {
	it('opens on its toggle and reports it through aria-expanded', () => {
		element('dd_products').click();

		expect(isShown('dropdownNavbar_products')).toBe(true);
		expect(element('dd_products').getAttribute('aria-expanded')).toBe('true');
	});

	it('closes the other open dropdown and resets its toggle', () => {
		element('dd_products').click();
		element('dd_projects').click();

		expect(isShown('dropdownNavbar_products')).toBe(false);
		expect(element('dd_products').getAttribute('aria-expanded')).toBe('false');
		expect(isShown('dropdownNavbar_projects')).toBe(true);
	});

	it('closes on a click outside and resets its toggle', () => {
		element('dd_products').click();

		element('page').click();

		expect(isShown('dropdownNavbar_products')).toBe(false);
		expect(element('dd_products').getAttribute('aria-expanded')).toBe('false');
	});

	it('closes on Escape before the hamburger does, giving focus back to its own toggle', () => {
		element('hamburger').click();
		element('dd_products').click();
		element('child-link').focus();

		pressEscape();

		expect(isShown('dropdownNavbar_products')).toBe(false);
		expect(element('dd_products').getAttribute('aria-expanded')).toBe('false');
		expect(document.activeElement).toBe(element('dd_products'));
		expect(isShown('navbar-dropdown')).toBe(true);
	});
});
