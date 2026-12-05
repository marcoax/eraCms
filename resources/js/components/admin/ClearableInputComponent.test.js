import { expect, it } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import ClearableInputComponent from './ClearableInputComponent.vue';

it('shows the existing field value from admin markup and clears it on click', async () => {
	const host = document.createElement('div');
	host.innerHTML = '<clearable-input-component name="slug" input-text="current-slug"></clearable-input-component>';
	const app = createApp({ components: { ClearableInputComponent } });
	app.config.globalProperties.$t = key => key;
	app.mount(host);
	try {
		const input = host.querySelector('input[name="slug"]');
		expect(input.value).toBe('current-slug');
		host.querySelector('button').click();
		await nextTick();
		expect(input.value).toBe('');
	} finally {
		app.unmount();
	}
});
