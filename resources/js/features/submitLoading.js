/**
 * Disables the submit buttons of a `[data-submit-loading]` form once it submits,
 * so the form cannot be sent twice and the button can show its loading state
 * with `group-disabled:` utilities. A page restored from the back/forward cache
 * gets its buttons back. Disabled buttons are left out of the submitted data,
 * so these buttons must not carry a `name`.
 */
export function initSubmitLoading() {
	document.addEventListener('submit', (event) => {
		if (event.defaultPrevented || !event.target.matches('[data-submit-loading]')) {
			return;
		}

		event.target.querySelectorAll('[type="submit"]').forEach((button) => {
			button.disabled = true;
		});
	});

	window.addEventListener('pageshow', (event) => {
		if (!event.persisted) {
			return;
		}

		document.querySelectorAll('[data-submit-loading] [type="submit"]').forEach((button) => {
			button.disabled = false;
		});
	});
}
