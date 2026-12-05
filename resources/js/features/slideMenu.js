/**
 * Slide Menu drawer behaviour: the animated open/close, plus the keyboard and
 * screen reader handling the drawer needs while it is the only thing on screen.
 */

import { createModalLayer } from './modalLayer';

/**
 * Whether closing the drawer animates: without a transition (reduced motion,
 * or no stylesheet) no `transitionend` would ever come to hide the panel.
 */
function hasTransition(element) {
	return parseFloat(window.getComputedStyle(element).transitionDuration) > 0;
}

export function initSlideMenu() {
	const bar = document.getElementById('main-bar');
	const toggle = document.getElementById('slide-menu-toggle');
	const panel = document.getElementById('slide-menu-panel');
	const drawer = panel?.querySelector('.slide-menu-drawer');

	if (!bar || !toggle || !panel || !drawer) {
		return;
	}

	const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

	// The bar sits behind the backdrop, so the drawer's contents are all Tab reaches.
	const layer = createModalLayer(panel);

	const collapseSubMenus = () => {
		panel.querySelectorAll('[data-dropdown-toggle]').forEach((subToggle) => {
			const subMenu = panel.querySelector(`[id="${subToggle.getAttribute('data-dropdown-toggle')}"]`);

			subToggle.setAttribute('aria-expanded', 'false');
			subMenu?.classList.add('hidden');
			subMenu?.removeAttribute('data-dropdown-open');
		});
	};

	const open = () => {
		panel.hidden = false;
		void panel.offsetHeight; // reflow, so the slide-in starts off screen
		panel.classList.add('is-open');
		toggle.setAttribute('aria-expanded', 'true');
		toggle.classList.add('open');
		document.documentElement.classList.add('slide-menu-open');
		layer.hideTheRestOfThePage();
		panel.querySelector('[data-slide-menu-close]:is(button)')?.focus();
	};

	const close = () => {
		panel.classList.remove('is-open');
		toggle.setAttribute('aria-expanded', 'false');
		toggle.classList.remove('open');
		document.documentElement.classList.remove('slide-menu-open');
		collapseSubMenus();
		layer.revealTheRestOfThePage();

		if (!hasTransition(drawer)) {
			panel.hidden = true;
		}

		// The panel is on its way to hidden, so focus cannot stay on a link
		// inside it — the browser would drop it to the top of the document.
		toggle.focus();
	};

	drawer.addEventListener('transitionend', (event) => {
		if (event.target === drawer && event.propertyName === 'transform' && !isOpen()) {
			panel.hidden = true;
		}
	});

	toggle.addEventListener('click', () => (isOpen() ? close() : open()));

	document.addEventListener('keydown', (event) => {
		if (!isOpen()) {
			return;
		}

		// An open sub-menu is the innermost layer: navigationToggles closes it
		// (and marks the event handled), so this press leaves the drawer open.
		if (event.key === 'Escape' && !event.defaultPrevented && !panel.querySelector('[data-dropdown-open]')) {
			close();

			return;
		}

		if (event.key === 'Tab') {
			layer.keepTabInside(event);
		}
	});

	panel.addEventListener('click', (event) => {
		if (event.target.closest('[data-slide-menu-close]')) {
			close();

			return;
		}

		const link = event.target.closest('a[href]');

		if (!link) {
			return;
		}

		const target = new URL(link.href, window.location.href);
		const staysOnThePage =
			target.origin === window.location.origin &&
			target.pathname === window.location.pathname &&
			target.search === window.location.search;

		if (staysOnThePage) {
			close();
		}
	});
}
