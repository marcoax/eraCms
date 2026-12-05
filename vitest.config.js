import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
	plugins: [vue()],
	test: {
		environment: 'happy-dom',
		include: ['resources/js/**/*.test.js'],
		// Node 25 ships its own `localStorage` global, which hides happy-dom's.
		execArgv: ['--no-experimental-webstorage'],
	},
});
