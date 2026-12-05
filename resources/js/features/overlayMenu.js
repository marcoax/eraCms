/**
 * Fullscreen menu behaviour: the overlay is a modal layer, so while it is open
 * focus stays inside it, the rest of the page is inert and Escape closes it.
 * Its sub-menus open one at a time from their `.overlay-dropdown-opener`.
 */

import { createModalLayer } from './modalLayer';

function setSubMenu(opener, isOpen) {
	const subMenu = document.getElementById(opener.getAttribute('aria-controls'));

	opener.setAttribute('aria-expanded', String(isOpen));

	if (subMenu) {
		subMenu.hidden = !isOpen;
	}
}

export function initOverlayMenu() {
	const overlay = document.getElementById('overlay-menu');
	const toggle = document.getElementById('overlay-menu-toggle');

	if (!overlay || !toggle) {
		return;
	}

	const isOpen = () => !overlay.hidden;
	const layer = createModalLayer(overlay);

	const open = () => {
		overlay.hidden = false;
		toggle.setAttribute('aria-expanded', 'true');
		document.documentElement.classList.add('overlay-menu-open');
		layer.hideTheRestOfThePage();
		overlay.querySelector('[data-overlay-menu-close]')?.focus();
	};

	const close = () => {
		overlay.hidden = true;
		toggle.setAttribute('aria-expanded', 'false');
		document.documentElement.classList.remove('overlay-menu-open');
		layer.revealTheRestOfThePage();
		toggle.focus();
	};

	toggle.addEventListener('click', () => (isOpen() ? close() : open()));

	overlay.addEventListener('click', (event) => {
		if (event.target.closest('[data-overlay-menu-close]')) {
			close();

			return;
		}

		const opener = event.target.closest('.overlay-dropdown-opener');

		if (!opener) {
			return;
		}

		const opensIt = opener.getAttribute('aria-expanded') !== 'true';

		overlay.querySelectorAll('.overlay-dropdown-opener[aria-expanded="true"]').forEach((other) => setSubMenu(other, false));
		setSubMenu(opener, opensIt);
	});

	document.addEventListener('keydown', (event) => {
		if (!isOpen()) {
			return;
		}

		if (event.key === 'Escape') {
			close();

			return;
		}

		if (event.key === 'Tab') {
			layer.keepTabInside(event);
		}
	});
}
