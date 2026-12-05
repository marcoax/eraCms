<?php

namespace App\Console\Commands\Support;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use PhpToken;
use Throwable;

/**
 * The `groups` and `section` entries of config/eraCms/admin/list.php as the installer reads and
 * edits their `hidden` flags on disk: read on every run, so hand edits since the application
 * booted count, and changed by editing text, so comments and the rest of the file survive. An
 * edit is written only once the edited file, evaluated, differs from the current one in exactly
 * the requested `hidden` flags.
 */
final readonly class DashboardGroupsFile
{
    private const string FLAG = "'hidden' => true";

    private const array NOTHING_FAILED = ['groups' => [], 'sections' => []];

    public function __construct(private string $path) {}

    /**
     * @return array<string, DashboardGroup>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->declarations('groups') as $code => $values) {
            $groups[$code] = DashboardGroup::fromDeclaration($code, $values);
        }

        return $groups;
    }

    /**
     * @return array<string, AdminSectionConfig>
     */
    public function sections(): array
    {
        $sections = [];

        foreach ($this->declarations('section') as $code => $values) {
            $sections[$code] = AdminSectionConfig::fromArray($values, $code);
        }

        return $sections;
    }

    /**
     * Adds or removes the hidden flag on each given group and section, writing nothing when any
     * of them cannot be edited or the edit would not change exactly those flags. A group is
     * edited on its one-line declaration; a section gets its flag on the line after its own
     * `'section' => '…',` entry.
     *
     * @param  array<string, bool>  $hiddenByGroup
     * @param  array<string, bool>  $hiddenBySection
     * @return array{groups: list<string>, sections: list<string>} the groups and sections whose declaration could not be edited, both empty once written
     */
    public function write(array $hiddenByGroup, array $hiddenBySection = []): array
    {
        $requested = ['groups' => $hiddenByGroup, 'sections' => $hiddenBySection];
        $everyCode = array_map(array_keys(...), $requested);
        $contents = (string) file_get_contents($this->path);

        if (preg_match("/\r(?!\n)/", $contents) === 1) {
            return $everyCode;
        }

        $lines = explode("\n", $contents);
        $tokens = array_values(array_filter(PhpToken::tokenize($contents), fn (PhpToken $token): bool => ! $token->isIgnorable()));
        $groupLines = $this->groupLines($tokens);
        $sectionLines = $this->sectionLines($tokens);
        $edits = ['groups' => [], 'sections' => []];

        foreach ($hiddenByGroup as $code => $hidden) {
            $index = $groupLines[$code] ?? null;
            $edited = $index === null ? null : $this->withFlag($lines[$index], $code, $hidden);

            if ($edited !== null) {
                $edits['groups'][$code] = [$index => [$edited]];
            }
        }

        foreach ($hiddenBySection as $code => $hidden) {
            $edit = isset($sectionLines[$code]) ? $this->sectionEdit($lines, ...$sectionLines[$code], hidden: $hidden) : null;

            if ($edit !== null) {
                $edits['sections'][$code] = $edit;
            }
        }

        $uneditable = [
            'groups' => array_keys(array_diff_key($hiddenByGroup, $edits['groups'])),
            'sections' => array_keys(array_diff_key($hiddenBySection, $edits['sections'])),
        ];

        if ($uneditable !== self::NOTHING_FAILED) {
            return $uneditable;
        }

        if ($this->replaceContents($this->applied($lines, [...array_values($edits['groups']), ...array_values($edits['sections'])]), $requested)) {
            return self::NOTHING_FAILED;
        }

        $failing = self::NOTHING_FAILED;

        foreach ($edits as $kind => $editsByCode) {
            foreach ($editsByCode as $code => $edit) {
                if (! $this->verifiesAlone($this->applied($lines, [$edit]), [...self::NOTHING_FAILED, $kind => [$code => $requested[$kind][$code]]])) {
                    $failing[$kind][] = (string) $code;
                }
            }
        }

        return $failing === self::NOTHING_FAILED ? $everyCode : $failing;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function declarations(string $key): array
    {
        $declarations = (require $this->path)[$key] ?? [];
        $found = [];

        foreach (is_array($declarations) ? $declarations : [] as $code => $values) {
            if (is_array($values)) {
                $found[(string) $code] = $values;
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $lines
     * @param  list<array<int, list<string>>>  $edits  each the lines replacing one or more lines, by index
     */
    private function applied(array $lines, array $edits): string
    {
        $replaced = array_map(fn (string $line): array => [$line], $lines);

        foreach ($edits as $edit) {
            $replaced = array_replace($replaced, $edit);
        }

        return implode("\n", array_merge(...$replaced));
    }

    /**
     * The line of each group declared on one line as a direct entry of the `groups` array of the
     * returned array, read from the PHP tokens so comments and nested arrays never match. A group
     * declared on several lines or more than once is left out, and every group is when the file
     * does not start with `return [` or declares `groups` more than once.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, int>
     */
    private function groupLines(array $tokens): array
    {
        $found = [];

        foreach ($this->declarationsOf($tokens, 'groups') as $code => [$declaration]) {
            if ($tokens[$declaration['key']]->line === $tokens[$declaration['close']]->line) {
                $found[$code] = $tokens[$declaration['key']]->line - 1;
            }
        }

        return $found;
    }

    /**
     * The first and last line of each section declared on several lines as a direct entry of the
     * `section` array of the returned array, under the same conditions as {@see groupLines()}.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, array{int, int}>
     */
    private function sectionLines(array $tokens): array
    {
        $found = [];

        foreach ($this->declarationsOf($tokens, 'section') as $code => [$declaration]) {
            if ($tokens[$declaration['key']]->line !== $tokens[$declaration['close']]->line) {
                $found[$code] = [$tokens[$declaration['key']]->line - 1, $tokens[$declaration['close']]->line - 1];
            }
        }

        return $found;
    }

    /**
     * The entries declared exactly once under the top-level key of the returned array, none
     * when the file does not start with `return [` or declares that key more than once.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, array{array{key: int, close: int}}>
     */
    private function declarationsOf(array $tokens, string $topLevelKey): array
    {
        if (count($tokens) < 2 || ! $tokens[0]->is(T_RETURN) || ! $tokens[1]->is('[')) {
            return [];
        }

        $blocks = $this->arrayEntries($tokens, 1)[$topLevelKey] ?? [];

        if (count($blocks) !== 1) {
            return [];
        }

        return array_filter(
            $this->arrayEntries($tokens, $blocks[0]['key'] + 2),
            fn (array $declarations): bool => count($declarations) === 1,
        );
    }

    /**
     * The direct `'key' => [...]` entries of the array opened at token $open, each as the token
     * indexes of its key and of its closing bracket; none when the array never closes. Brackets
     * are matched by token ID, so text inside strings never counts as one.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, list<array{key: int, close: int}>>
     */
    private function arrayEntries(array $tokens, int $open): array
    {
        $entries = [];
        $depth = 0;
        $entryKey = null;

        for ($index = $open, $count = count($tokens); $index < $count; $index++) {
            $token = $tokens[$index];

            if (in_array($token->id, [ord('['), ord('('), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                $depth++;

                if ($depth === 2 && $token->id === ord('[') && $this->opensKeyedEntry($tokens, $index, $open)) {
                    $entryKey = $index - 2;
                }
            } elseif (in_array($token->id, [ord(']'), ord(')'), ord('}')], true)) {
                $depth--;

                if ($depth === 0) {
                    return $entries;
                }

                if ($depth === 1 && $entryKey !== null) {
                    $entries[substr($tokens[$entryKey]->text, 1, -1)][] = ['key' => $entryKey, 'close' => $index];
                    $entryKey = null;
                }
            }
        }

        return [];
    }

    /**
     * Whether the bracket at $index opens the value of a plain single-quoted key that starts an
     * entry of the array opened at $open.
     *
     * @param  list<PhpToken>  $tokens
     */
    private function opensKeyedEntry(array $tokens, int $index, int $open): bool
    {
        return $index - 3 >= $open
            && $tokens[$index - 1]->is(T_DOUBLE_ARROW)
            && $tokens[$index - 2]->is(T_CONSTANT_ENCAPSED_STRING)
            && preg_match("/^'[^'\\\\]+'$/", $tokens[$index - 2]->text) === 1
            && ($index - 3 === $open || $tokens[$index - 3]->is(','));
    }

    /**
     * The declaration line with the flag added or removed, or null when the line is not a flat
     * one-line array of plain values, or carries `hidden` in another form.
     */
    private function withFlag(string $line, string $code, bool $hidden): ?string
    {
        $value = "'[^'\\\\]*'|true|false|-?\d+";
        $entry = "'\w+' => (?:{$value})";

        if (! preg_match("/^(\s*'".preg_quote($code, '/')."' => \[)((?:{$entry})(?:, {$entry})*)?(\],?\s*)$/", $line, $matches)) {
            return null;
        }

        [, $opening, $entries, $closing] = $matches;
        $others = array_values(array_filter(
            $entries === '' ? [] : explode(', ', $entries),
            fn (string $item): bool => $item !== self::FLAG,
        ));

        if (preg_grep("/^'hidden' =>/", $others) !== []) {
            return null;
        }

        return $opening.implode(', ', $hidden ? [...$others, self::FLAG] : $others).$closing;
    }

    /**
     * The flag line inserted after the section's own `'section' => '…',` entry, or removed, keyed
     * by the line it replaces; null when that entry or the flag is not found once, on its own line,
     * among the direct entries of the declaration, or when `hidden` is there in another form.
     *
     * @param  list<string>  $lines
     * @return array<int, list<string>>|null
     */
    private function sectionEdit(array $lines, int $first, int $last, bool $hidden): ?array
    {
        $indent = str_repeat(' ', strlen($lines[$first]) - strlen(ltrim($lines[$first])) + 4);
        $entries = array_slice($lines, $first + 1, $last - $first - 1, preserve_keys: true);
        $sectionEntries = preg_grep('/^'.$indent."'section' => '[^'\\\\]*',$/", $entries);
        $hiddenEntries = preg_grep('/^'.$indent."'hidden' =>/", $entries);

        if ($hidden) {
            return count($sectionEntries) === 1 && $hiddenEntries === []
                ? [array_key_first($sectionEntries) => [reset($sectionEntries), $indent.self::FLAG.',']]
                : null;
        }

        return count($hiddenEntries) === 1 && reset($hiddenEntries) === $indent.self::FLAG.','
            ? [array_key_first($hiddenEntries) => []]
            : null;
    }

    /**
     * @param  array{groups: array<string, bool>, sections: array<string, bool>}  $requested
     */
    private function replaceContents(string $contents, array $requested): bool
    {
        $temporaryFile = $this->temporaryFileBeside();

        if ($temporaryFile === false) {
            return false;
        }

        $permissions = @fileperms($this->path);

        if (@file_put_contents($temporaryFile, $contents, LOCK_EX) !== strlen($contents)
            || $permissions === false
            || ! $this->changesOnlyFlags($temporaryFile, $requested)
            || ! @chmod($temporaryFile, $permissions & 0777)
            || ! @rename($temporaryFile, $this->path)) {
            @unlink($temporaryFile);

            return false;
        }

        return true;
    }

    /**
     * Whether the candidate file evaluates to the current configuration with only the given
     * groups' and sections' `hidden` flags set or removed, so an edit that lands on a declaration
     * later overridden, or outside the effective `groups` or `section`, is never written.
     *
     * @param  array{groups: array<string, bool>, sections: array<string, bool>}  $requested
     */
    private function changesOnlyFlags(string $candidate, array $requested): bool
    {
        try {
            $expected = self::evaluate($this->path);
            $actual = self::evaluate($candidate);
        } catch (Throwable) {
            return false;
        }

        if (! is_array($expected) || ! is_array($actual)) {
            return false;
        }

        foreach (['groups' => 'groups', 'sections' => 'section'] as $kind => $key) {
            foreach ($requested[$kind] as $code => $hidden) {
                if (! is_array($expected[$key][$code] ?? null) || ! is_array($actual[$key][$code] ?? null)
                    || ($hidden ? ($actual[$key][$code]['hidden'] ?? null) !== true : array_key_exists('hidden', $actual[$key][$code]))) {
                    return false;
                }

                unset($expected[$key][$code]['hidden'], $actual[$key][$code]['hidden']);
            }
        }

        return $actual === $expected;
    }

    /**
     * @param  array{groups: array<string, bool>, sections: array<string, bool>}  $requested
     * @return bool whether this edit alone passes {@see changesOnlyFlags()}, to name the entries that fail a batch
     */
    private function verifiesAlone(string $contents, array $requested): bool
    {
        $temporaryFile = $this->temporaryFileBeside();

        if ($temporaryFile === false) {
            return false;
        }

        $verified = @file_put_contents($temporaryFile, $contents) === strlen($contents)
            && $this->changesOnlyFlags($temporaryFile, $requested);
        @unlink($temporaryFile);

        return $verified;
    }

    /**
     * A new file in the directory of list.php, readable only by its owner until it is verified,
     * or false when it cannot be created there: tempnam() would otherwise fall back to the system
     * temp directory, and a rename across devices copies over the live file instead.
     */
    private function temporaryFileBeside(): string|false
    {
        $directory = dirname($this->path);
        $temporaryFile = @tempnam($directory, '.eracms-list-');

        if ($temporaryFile === false) {
            return false;
        }

        if (realpath(dirname($temporaryFile)) !== realpath($directory)) {
            @unlink($temporaryFile);

            return false;
        }

        return $temporaryFile;
    }

    private static function evaluate(string $file): mixed
    {
        return require $file;
    }
}
