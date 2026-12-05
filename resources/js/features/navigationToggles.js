/**
 * Toggles for the default and slide navigation: `[data-collapse-toggle=ID]`
 * shows or hides the element `#ID` (the phone link list), `[data-dropdown-toggle=ID]`
 * opens one dropdown at a time. Both report their state through `aria-expanded`,
 * and Escape closes the innermost open one, giving focus back to its toggle.
 * Listeners are delegated to the document, so markup rendered later is covered.
 */

const toggleFor = (attribute, id) => document.querySelector(`[${attribute}="${id}"]`);

function setDropdown(dropdown, isOpen) {
	dropdown.classList.toggle('hidden', !isOpen);
	toggleFor('data-dropdown-toggle', dropdown.id)?.setAttribute('aria-expanded', String(isOpen));

	if (isOpen) {
		dropdown.setAttribute('data-dropdown-target', '');
		dropdown.setAttribute('data-dropdown-open', 'true');
	} else {
		dropdown.removeAttribute('data-dropdown-open');
	}
}

function closeDropdowns(except = null) {
	document.querySelectorAll('[data-dropdown-open]').forEach((dropdown) => {
		if (dropdown !== except) {
			setDropdown(dropdown, false);
		}
	});
}

function onClick(event) {
	const dropdownToggle = event.target.closest('[data-dropdown-toggle]');
	const collapseToggle = event.target.closest('[data-collapse-toggle]');

	if (dropdownToggle) {
		event.preventDefault();
		const dropdown = document.getElementById(dropdownToggle.getAttribute('data-dropdown-toggle'));

		if (dropdown) {
			closeDropdowns(dropdown);
			setDropdown(dropdown, dropdown.classList.contains('hidden'));
		}

		return;
	}

	if (collapseToggle) {
		event.preventDefault();
		const target = document.getElementById(collapseToggle.getAttribute('data-collapse-toggle'));

		if (target) {
			const isOpen = target.classList.toggle('hidden') === false;
			collapseToggle.setAttribute('aria-expanded', String(isOpen));
		}

		return;
	}

	document.querySelectorAll('[data-dropdown-open]').forEach((dropdown) => {
		if (!dropdown.contains(event.target)) {
			setDropdown(dropdown, false);
		}
	});
}

function onKeydown(event) {
	if (event.key !== 'Escape') {
		return;
	}

	const openDropdown = document.querySelector('[data-dropdown-open]');

	if (openDropdown) {
		event.preventDefault();
		setDropdown(openDropdown, false);
		toggleFor('data-dropdown-toggle', openDropdown.id)?.focus();

		return;
	}

	const expandedCollapse = document.querySelector('[data-collapse-toggle][aria-expanded="true"]');
	const target = expandedCollapse && document.getElementById(expandedCollapse.getAttribute('data-collapse-toggle'));

	if (target) {
		event.preventDefault();
		target.classList.add('hidden');
		expandedCollapse.setAttribute('aria-expanded', 'false');
		expandedCollapse.focus();
	}
}

export function initNavigationToggles() {
	document.addEventListener('click', onClick);
	document.addEventListener('keydown', onKeydown);
}
