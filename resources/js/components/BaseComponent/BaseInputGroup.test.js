import { afterEach, expect, it } from 'vitest';
import { createApp } from 'vue';
import BaseInputGroup from './BaseInputGroup.vue';

let app;
afterEach(() => { app?.unmount(); document.body.innerHTML = ''; });

function mountInputGroup(props = {}) {
	const host = document.createElement('div');

	document.body.append(host);
	app = createApp(BaseInputGroup, props);
	app.mount(host);
	return host;
}

it('renders the prepend icon before the input and the append icon after it', () => {
	const host = mountInputGroup({ prepend: 'fas fa-search', append: 'fas fa-times', name: 'searchText' });
	const children = [...host.querySelector('.input-group').children];

	expect(children.map(child => child.tagName)).toEqual(['SPAN', 'INPUT', 'SPAN']);
	expect(children[0].querySelector('i').className).toBe('fas fa-search');
	expect(children[2].querySelector('i').className).toBe('fas fa-times');
	expect(children[1].hasAttribute('prepend')).toBe(false);
	expect(children[1].hasAttribute('append')).toBe(false);
});

it('renders only the input when no icon is given', () => {
	const host = mountInputGroup({ name: 'searchText' });

	expect(host.querySelectorAll('.input-group > *')).toHaveLength(1);
});
