import globals from 'globals'
import pluginJs from '@eslint/js'
import pluginVue from 'eslint-plugin-vue'
import tseslint from 'typescript-eslint'

export default tseslint.config(
    { files: ['**/*.{js,mjs,cjs,ts,vue}'] },
    {
        languageOptions: {
            globals: {
                ...globals.browser,
                // Assigned on window at runtime by the website and admin entry points
                _: 'readonly',
                App: 'readonly',
                cartBus: 'readonly',
                emitterHub: 'readonly',
                urlAjaxHandlerCms: 'readonly',
                // Loaded by third-party script tags
                gmap_config: 'readonly',
                google: 'readonly',
                grecaptcha: 'readonly',
            },
        },
    },
    {
        files: ['*.{js,mjs,cjs}'],
        languageOptions: { globals: globals.node },
    },
    pluginJs.configs.recommended,
    ...tseslint.configs.recommended,
    ...pluginVue.configs['flat/recommended'],
    {
        files: ['**/*.vue'],
        languageOptions: {
            parserOptions: {
                parser: tseslint.parser,
            },
        },
    },
    {
        // Tests mount inline stub and host components next to the one under test
        files: ['**/*.test.{js,ts}'],
        rules: { 'vue/one-component-per-file': 'off' },
    },
    {
        // Local, untracked folders: handoff/ (design mockups, see .git/info/exclude), .pi/ and evals/ (see .gitignore)
        ignores: ['node_modules', 'public', 'vendor', 'bootstrap/ssr', '.claude/worktrees', 'handoff', '.pi', 'evals'],
    },
)
