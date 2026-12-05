<?php

namespace Tests\Unit\Admin;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class AdminCommentComplianceTest extends TestCase
{
    #[Test]
    public function admin_comments_do_not_exceed_the_baseline(): void
    {
        $baseline = json_decode(file_get_contents(__DIR__.'/admin-comment-baseline.json'), true, flags: JSON_THROW_ON_ERROR);
        $comments = $this->adminComments(dirname(__DIR__, 3).'/app/eraCms/Admin');
        $current = array_map(count(...), $comments);
        ksort($baseline);
        ksort($current);

        $newComments = [];
        foreach ($comments as $fingerprint => $locations) {
            if (count($locations) > ($baseline[$fingerprint] ?? 0)) {
                $newComments[] = implode(', ', $locations);
            }
        }

        $this->assertSame($baseline, $current, $newComments === []
            ? 'Remove or decrement the retired entries in admin-comment-baseline.json.'
            : "New Admin comments (matching locations):\n".implode("\n", $newComments));
    }

    #[Test]
    public function type_annotations_and_generated_markers_are_exempt(): void
    {
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @template TModel of Model */'));
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @mixin Model */'));
        $this->assertTrue($this->isExemptComment(T_COMMENT, '// @generated'));
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @generated */'));
    }

    #[Test]
    public function phpdoc_references_to_files_and_decisions_are_exempt(): void
    {
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @link docs/adr/0012-project-admin-list-data-before-sending-it-to-vue.md */'));
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @see app/eraCms/Admin/AdminListData.php */'));
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @see AdminListData::toArray() */'));
        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, '/** @link https://example.com/issues/1 */'));
        $this->assertFalse($this->isExemptComment(T_DOC_COMMENT, '/** @link */'));
        $this->assertFalse($this->isExemptComment(T_DOC_COMMENT, '/** @see because two sections may share a model */'));
        $this->assertFalse($this->isExemptComment(T_DOC_COMMENT, '/** @see docs/adr/0012-project-admin-list-data-before-sending-it-to-vue.md for the reason */'));
        $this->assertFalse($this->isExemptComment(T_DOC_COMMENT, '/** @link docs/adr/9999-missing.md */'));
    }

    #[Test]
    public function multiline_shapes_are_exempt_only_when_the_block_contains_annotations(): void
    {
        $shape = <<<'PHPDOC'
            /**
             * @return array{
             *     user: array{id: int, name: string},
             *     delimiter: '}',
             * }
            PHPDOC;

        $this->assertTrue($this->isExemptComment(T_DOC_COMMENT, $shape."\n */"));
        $this->assertFalse($this->isExemptComment(T_DOC_COMMENT, $shape."\n * Ordinary prose.\n */"));
    }

    /** @return array<string, list<string>> */
    private function adminComments(string $directory): array
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
        $comments = [];

        foreach ($files as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $path = substr($file->getPathname(), strlen($directory) + 1);
            foreach (token_get_all(file_get_contents($file->getPathname())) as $token) {
                if (! is_array($token) || ! in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }

                [$type, $text, $line] = $token;
                $text = str_replace("\r\n", "\n", $text);
                if (! $this->isExemptComment($type, $text)) {
                    $fingerprint = $path.' '.hash('sha256', $text);
                    $comments[$fingerprint][] = $path.':'.$line;
                }
            }
        }

        return $comments;
    }

    private function isExemptComment(int $type, string $text): bool
    {
        if (preg_match('~\A(?://|/\*\*?)\s*SPDX-License-Identifier: [\w.+() -]+(?:\*/)?\z~', $text) === 1) {
            return true;
        }

        if (preg_match('~\A(?://|/\*\*?)\s*@generated\s*(?:\*/)?\z~', $text) === 1) {
            return true;
        }

        if ($type !== T_DOC_COMMENT) {
            return preg_match('~\A//\s*@phpstan-ignore(?:-line|-next-line)?(?:\s|$)~', $text) === 1;
        }

        $annotationFound = false;
        $shapeDepth = 0;
        foreach (explode("\n", substr($text, 3, -2)) as $line) {
            $line = trim($line, " \t*");
            if ($line === '') {
                continue;
            }

            if ($shapeDepth === 0 && preg_match('/\A@(?:link|see)(?:\s|\z)/', $line) === 1) {
                if (! $this->isReference(trim(preg_replace('/\A@\w+/', '', $line)))) {
                    return false;
                }

                $annotationFound = true;

                continue;
            }

            if ($shapeDepth === 0) {
                if (preg_match('/\A@(?:phpstan-(?:type|import-type)|(?:phpstan-)?(?:param|return|var|throws|template(?:-covariant|-contravariant)?|mixin|extends|implements|use|property(?:-read|-write)?))\s+\S/', $line) !== 1) {
                    return false;
                }

                $annotationFound = true;
                if (preg_match('/\b(?:array|list|object)\s*\{/', $line) !== 1) {
                    continue;
                }
            }

            foreach (token_get_all('<?php '.$line) as $token) {
                if ($token === '{') {
                    $shapeDepth++;
                } elseif ($token === '}') {
                    $shapeDepth--;
                }
            }
        }

        return $annotationFound && $shapeDepth === 0;
    }

    /**
     * A `@see`/`@link` target with nothing after it: a URL, a repository path that exists, or a class, method or function symbol.
     */
    private function isReference(string $target): bool
    {
        return preg_match('~\Ahttps?://\S+\z~', $target) === 1
            || preg_match('~\A\\\\?[A-Z]\w*(?:\\\\\w+)*(?:::\$?\w+(?:\(\))?)?\z|\A\w+\(\)\z~', $target) === 1
            || (preg_match('~\A[\w./-]+\z~', $target) === 1 && file_exists(dirname(__DIR__, 3).'/'.$target));
    }
}
