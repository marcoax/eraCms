<?php

namespace App\Console\Commands\Support\Traits;

use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface as DotenvException;

trait WritesEnvironmentFile
{
    /**
     * Upsert a key/value pair into the application's .env file.
     */
    private function writeEnv(string $key, string $value): bool
    {
        return $this->writeEnvironment([$key => $value]);
    }

    /**
     * Upsert several key/value pairs into the application's .env file, replacing it with one rename and only with contents that read back as the given values.
     *
     * @param  array<string, string>  $values
     */
    private function writeEnvironment(array $values): bool
    {
        $file = $this->getLaravel()->environmentFilePath();

        if (! is_file($file) || ! is_readable($file) || ! is_writable($file)) {
            return false;
        }

        $contents = @file_get_contents($file);

        if ($contents === false) {
            return false;
        }

        $lines = explode("\n", $contents);
        $assignments = $this->assignmentLines($lines);
        $appended = [];

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->environmentValue($value);

            if (! array_key_exists($key, $assignments)) {
                $appended[] = $line;

                continue;
            }

            if ($assignments[$key] === null) {
                return false;
            }

            foreach ($assignments[$key] as $index) {
                $lines[$index] = $line;
            }
        }

        $contents = implode("\n", $lines);

        if ($appended !== []) {
            $contents = rtrim($contents, "\r\n")."\n".implode("\n", $appended)."\n";
        }

        if (! $this->readsBackAs($contents, $values)) {
            return false;
        }

        $temporaryFile = @tempnam(dirname($file), '.eracms-env-');

        if ($temporaryFile === false) {
            return false;
        }

        $written = @file_put_contents($temporaryFile, $contents, LOCK_EX);

        $permissions = @fileperms($file);

        if ($written !== strlen($contents) || $permissions === false || ! @chmod($temporaryFile, $permissions & 0777)) {
            @unlink($temporaryFile);

            return false;
        }

        if (! @rename($temporaryFile, $file)) {
            @unlink($temporaryFile);

            return false;
        }

        return true;
    }

    /**
     * The lines assigning each key, skipping the lines inside a quoted multiline value; null for a key with a multiline value, which a one-line replacement would cut.
     *
     * @param  list<string>  $lines
     * @return array<string, list<int>|null>
     */
    private function assignmentLines(array $lines): array
    {
        $assignments = [];
        $openQuote = null;

        foreach ($lines as $index => $line) {
            if ($openQuote !== null) {
                if ($this->closesQuote($line, $openQuote)) {
                    $openQuote = null;
                }

                continue;
            }

            if (! preg_match('/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_.]*)\s*=\s*(["\']?)(.*)$/', $line, $matches)) {
                continue;
            }

            [, $key, $quote, $rest] = $matches;

            if ($quote !== '' && ! $this->closesQuote($rest, $quote)) {
                $openQuote = $quote;
                $assignments[$key] = null;

                continue;
            }

            if (! array_key_exists($key, $assignments) || $assignments[$key] !== null) {
                $assignments[$key][] = $index;
            }
        }

        return $assignments;
    }

    /**
     * Whether the text holds the closing quote; inside double quotes a backslash escapes it.
     */
    private function closesQuote(string $text, string $quote): bool
    {
        return $quote === "'" ? str_contains($text, "'") : (bool) preg_match('/(?<!\\\\)(?:\\\\\\\\)*"/', $text);
    }

    /**
     * A last check that the parser reads the new contents as the given values.
     *
     * @param  array<string, string>  $values
     */
    private function readsBackAs(string $contents, array $values): bool
    {
        try {
            $parsed = Dotenv::parse($contents);
        } catch (DotenvException) {
            return false;
        }

        foreach ($values as $key => $value) {
            if (($parsed[$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * Double-quotes a value the .env parser would otherwise cut at a space or #, or expand at a $.
     */
    private function environmentValue(string $value): string
    {
        if (! preg_match('/[\s#"$\\\\\']/', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}
