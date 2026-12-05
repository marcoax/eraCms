# Coding Standards

Standards live in `.ai/rules/`. Open `.ai/rules/index.md`, then read only the rule files whose globs cover the paths in the diff.

For PHP in the diff, also apply `.claude/skills/laravel-best-practices/SKILL.md`; the implementation skill does not load it.

## Existing mechanism first

For every new config key, option or mechanism in the diff, search the repo for an existing one that already produces the same result (e.g. `'group' => true` in `config/eraCms/admin/list.php` titles a sidebar block). If one exists, report the new code as a duplicate and name the existing mechanism with its file. Example: a past change added `menu.top-bar.label` across 8 files where one `'group' => true` line was enough.
