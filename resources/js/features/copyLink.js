const FEEDBACK_DURATION = 2000;

/**
 * Briefly shows `label` in the status next to the control, then clears it.
 */
function showStatus(status, label) {
	if (!status) return;
	status.textContent = label;
	clearTimeout(status.copyLinkTimer);
	status.copyLinkTimer = setTimeout(() => {
		status.textContent = '';
	}, FEEDBACK_DURATION);
}

/**
 * The "copy link" channel of `x-website.widgets.sharer`: a click on a
 * `[data-copy-link]` control copies its permalink and briefly shows the
 * control's `data-copied-label` in the status next to it. A browser without
 * the Clipboard API shows `data-copy-unavailable-label` instead. The listener
 * is delegated to the document, so it also covers sharers rendered after it.
 */
export function initCopyLink() {
	document.addEventListener('click', (event) => {
		const control = event.target.closest('[data-copy-link]');
		if (!control) return;

		const status = control.parentElement?.querySelector('[data-copy-link-status]');

		if (!navigator.clipboard?.writeText) {
			showStatus(status, control.dataset.copyUnavailableLabel);
			return;
		}

		navigator.clipboard.writeText(control.dataset.copyLink).then(() => {
			showStatus(status, control.dataset.copiedLabel);
		}).catch(() => {});
	});
}
