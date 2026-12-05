<?php

namespace App\eraCms\Tools;

use Illuminate\Database\ConnectionInterface;

/**
 * Compares the schema shipped in db/era_install.sql with the one the migrations build.
 *
 * Structural drift (tables, columns, keys) breaks the application on one of the two
 * installation paths; cosmetic drift (engine, charset, collation) does not, so the two
 * are reported apart.
 *
 * @phpstan-type ParsedTable array{columns: array<string, string>, keys: list<string>, engine: string, charset: string, collation: string}
 */
readonly class SchemaComparison
{
    /** @var array<string, ParsedTable> */
    private array $dumpTables;

    /** @var array<string, ParsedTable> */
    private array $migrationTables;

    public function __construct(ConnectionInterface $dump, ConnectionInterface $migrations)
    {
        $this->dumpTables = $this->read($dump);
        $this->migrationTables = $this->read($migrations);
    }

    /**
     * @return list<string>
     */
    public function tablesOnlyInDump(): array
    {
        return array_values(array_diff(array_keys($this->dumpTables), array_keys($this->migrationTables)));
    }

    /**
     * @return list<string>
     */
    public function tablesOnlyInMigrations(): array
    {
        return array_values(array_diff(array_keys($this->migrationTables), array_keys($this->dumpTables)));
    }

    /**
     * Columns and keys are reported together: both are definition lines, and a key line says so itself.
     *
     * @return array<string, array{onlyInDump: list<string>, onlyInMigrations: list<string>, changed: list<array{dump: string, migrations: string}>}>
     */
    public function structuralDifferences(): array
    {
        $differences = [];

        foreach ($this->sharedTables() as $name) {
            $dump = $this->dumpTables[$name];
            $migrations = $this->migrationTables[$name];

            $difference = [
                'onlyInDump' => [
                    ...array_values(array_diff_key($dump['columns'], $migrations['columns'])),
                    ...array_values(array_diff($dump['keys'], $migrations['keys'])),
                ],
                'onlyInMigrations' => [
                    ...array_values(array_diff_key($migrations['columns'], $dump['columns'])),
                    ...array_values(array_diff($migrations['keys'], $dump['keys'])),
                ],
                'changed' => $this->changedColumns($dump['columns'], $migrations['columns']),
            ];

            if ($difference !== array_fill_keys(['onlyInDump', 'onlyInMigrations', 'changed'], [])) {
                $differences[$name] = $difference;
            }
        }

        return $differences;
    }

    /**
     * @return array<string, array<string, array{dump: string, migrations: string}>> table => attribute => the two values
     */
    public function cosmeticDifferences(): array
    {
        $differences = [];

        foreach ($this->sharedTables() as $name) {
            $dump = $this->dumpTables[$name];
            $migrations = $this->migrationTables[$name];

            $attributes = array_filter([
                'engine' => $this->pairIfDifferent($dump['engine'], $migrations['engine']),
                'charset' => $this->pairIfDifferent($dump['charset'], $migrations['charset']),
                'collation' => $this->pairIfDifferent($dump['collation'], $migrations['collation']),
            ]);

            if ($attributes !== []) {
                $differences[$name] = $attributes;
            }
        }

        return $differences;
    }

    /**
     * Report known legacy activation names, not arbitrary boolean columns.
     *
     * @return list<string> Qualified table.column names from either installation path
     */
    public function nonstandardActivationColumns(): array
    {
        $columns = [];

        foreach ([$this->dumpTables, $this->migrationTables] as $tables) {
            foreach ($tables as $table => $schema) {
                if (preg_match('/^`pub` tinyint\(1\)(?: |$)/i', $schema['columns']['pub'] ?? '')) {
                    $columns["$table.pub"] = true;
                }
            }
        }

        return array_keys($columns);
    }

    public function hasStructuralDifferences(): bool
    {
        return $this->tablesOnlyInDump() !== []
            || $this->tablesOnlyInMigrations() !== []
            || $this->structuralDifferences() !== [];
    }

    public function hasCosmeticDifferences(): bool
    {
        return $this->cosmeticDifferences() !== [];
    }

    /**
     * @return array<string, ParsedTable>
     */
    private function read(ConnectionInterface $connection): array
    {
        $tables = [];

        foreach ($connection->select('SHOW TABLES') as $row) {
            $name = current((array) $row);
            $create = $connection->select('SHOW CREATE TABLE `'.$name.'`')[0]->{'Create Table'};
            $tables[$name] = $this->parse($create);
        }

        ksort($tables);

        return $tables;
    }

    /**
     * @return ParsedTable
     */
    private function parse(string $createStatement): array
    {
        $lines = preg_split('/\R/', trim($createStatement));

        array_shift($lines);
        $options = array_pop($lines);

        $columns = [];
        $keys = [];

        foreach ($lines as $line) {
            $definition = rtrim(trim($line), ',');

            if (preg_match('/^`(?<column>[^`]+)`/', $definition, $column)) {
                /** Charset and collation are lifted out here so that they are reported as cosmetic drift, not as a changed column. */
                $columns[$column['column']] = preg_replace('/ (?:CHARACTER SET|COLLATE) [A-Za-z0-9_]+/', '', $definition);

                continue;
            }

            $keys[] = $definition;
        }

        return [
            'columns' => $columns,
            'keys' => $keys,
            'engine' => $this->option($options, 'ENGINE'),
            'charset' => $this->option($options, 'DEFAULT CHARSET'),
            'collation' => $this->option($options, 'COLLATE'),
        ];
    }

    private function option(string $options, string $name): string
    {
        preg_match('/\b'.preg_quote($name, '/').'=(?<value>[A-Za-z0-9_]+)/', $options, $matches);

        return $matches['value'] ?? '';
    }

    /**
     * @return list<string>
     */
    private function sharedTables(): array
    {
        return array_values(array_intersect(array_keys($this->dumpTables), array_keys($this->migrationTables)));
    }

    /**
     * @param  array<string, string>  $dump
     * @param  array<string, string>  $migrations
     * @return list<array{dump: string, migrations: string}>
     */
    private function changedColumns(array $dump, array $migrations): array
    {
        $changed = [];

        foreach (array_intersect_key($dump, $migrations) as $column => $definition) {
            if ($definition !== $migrations[$column]) {
                $changed[] = ['dump' => $definition, 'migrations' => $migrations[$column]];
            }
        }

        return $changed;
    }

    /**
     * @return array{dump: string, migrations: string}|null
     */
    private function pairIfDifferent(string $dump, string $migrations): ?array
    {
        return $dump === $migrations ? null : ['dump' => $dump, 'migrations' => $migrations];
    }
}
