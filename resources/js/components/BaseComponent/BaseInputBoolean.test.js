import { expect, it, vi } from 'vitest';
import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BaseInputBoolean from './BaseInputBoolean.vue';

it('renders custom labels from kebab-case attributes and still emits the chosen value', () => {
	const host = document.createElement('div');
	host.innerHTML = '<base-input-boolean :content="1" label-yes="Enabled" label-no="Disabled" @update:content="updateContent"></base-input-boolean>';
	const updateContent = vi.fn();
	const app = createApp({ components: { BaseInputBoolean }, methods: { updateContent } });
	app.mount(host);
	try {
		const [yes, no] = host.querySelectorAll('button');
		expect(yes.textContent.trim()).toBe('Enabled');
		expect(no.textContent.trim()).toBe('Disabled');
		const input = host.querySelector('input');
		expect(input.value).toBe('1');
		input.dispatchEvent(new Event('input'));
		yes.click();
		no.click();
		input.dispatchEvent(new Event('input'));
		expect(updateContent.mock.calls).toEqual([[1], [1], [0], [0]]);
	} finally {
		app.unmount();
	}
});
