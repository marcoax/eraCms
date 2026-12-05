import { afterEach, expect, it } from 'vitest';
import { createApp, nextTick } from 'vue';
import CheckGridComponent from './CheckGridComponent.vue';

let app;
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

function mount(data, value) {
	const host = document.createElement('div');
	document.body.append(host);
	app = createApp(CheckGridComponent, { data, value, field: 'tags' });
	app.config.globalProperties.$t = key => key;
	app.mount(host);
	return () => [...host.querySelectorAll('input[name="tags[]"]')].map(input => input.checked);
}

function change(input, checked) {
	input.checked = checked;
	input.dispatchEvent(new Event('change'));
}

it('starts from the selected values and keeps a single toggle through select all', async () => {
	const checkedStates = mount([{ id: 1, title: 'A' }, { id: 2, title: 'B' }, { id: 3, title: 'C' }], [1]);
	await nextTick();
	expect(checkedStates()).toEqual([true, false, false]);

	change(document.querySelectorAll('input[name="tags[]"]')[1], true);
	await nextTick();
	expect(checkedStates()).toEqual([true, true, false]);

	change(document.querySelector('input[aria-label="admin.label.select_all"]'), false);
	await nextTick();
	expect(checkedStates()).toEqual([false, false, false]);

	change(document.querySelector('input[aria-label="admin.label.select_all"]'), true);
	await nextTick();
	expect(checkedStates()).toEqual([true, true, true]);
});
