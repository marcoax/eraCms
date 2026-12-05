import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { initCopyLink } from './copyLink';

/**
 * Mirrors the markup `x-website.widgets.sharer` renders for the `copy_link`
 * channel: the button carrying the permalink and the status next to it.
 */
function renderSharer() {
	document.body.innerHTML = `
		<div class="page-share">
			<button type="button" data-copy-link="https://example.test/page" data-copied-label="Link copied" data-copy-unavailable-label="Copying is not available"></button>
			<span role="status" data-copy-link-status></span>
		</div>
	`;
}

const writeText = vi.fn(() => Promise.resolve());

beforeAll(() => {
	Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true });
	initCopyLink();
});

beforeEach(() => {
	vi.useFakeTimers();
	writeText.mockClear();
	renderSharer();
});

afterEach(() => {
	vi.useRealTimers();
});

describe('copying the page link', () => {
	it('puts the permalink on the clipboard', () => {
		document.querySelector('[data-copy-link]').click();

		expect(writeText).toHaveBeenCalledWith('https://example.test/page');
	});

	it('confirms the copy, then clears the confirmation', async () => {
		document.querySelector('[data-copy-link]').click();
		await vi.advanceTimersByTimeAsync(0);

		const status = document.querySelector('[data-copy-link-status]');
		expect(status.textContent).toBe('Link copied');

		await vi.advanceTimersByTimeAsync(2000);
		expect(status.textContent).toBe('');
	});

	it('says nothing when the copy is refused', async () => {
		writeText.mockImplementationOnce(() => Promise.reject(new Error('denied')));

		document.querySelector('[data-copy-link]').click();
		await vi.advanceTimersByTimeAsync(0);

		expect(document.querySelector('[data-copy-link-status]').textContent).toBe('');
	});

	it('says copying is unavailable when the browser has no clipboard', async () => {
		Object.defineProperty(navigator, 'clipboard', { value: undefined, configurable: true });

		try {
			expect(() => document.querySelector('[data-copy-link]').click()).not.toThrow();
			await vi.advanceTimersByTimeAsync(0);

			const status = document.querySelector('[data-copy-link-status]');
			expect(status.textContent).toBe('Copying is not available');

			await vi.advanceTimersByTimeAsync(2000);
			expect(status.textContent).toBe('');
		} finally {
			Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true });
		}
	});
});
