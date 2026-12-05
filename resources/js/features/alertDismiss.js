/**
 * Closes `x-ui.alert` without Bootstrap JS: a click on a `[data-alert-dismiss]`
 * control removes the alert around it. The listener is delegated to the
 * document, so it also covers alerts rendered after it is registered.
 */
export function initAlertDismiss() {
	document.addEventListener('click', (event) => {
		event.target.closest('[data-alert-dismiss]')?.closest('.alert')?.remove();
	});
}
