<?php

namespace App\Console\Commands;

use App\eraCms\Tools\SchemaComparison;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The schema lives in two places — the migrations and db/era_install.sql — and nothing
 * else compares them. This command builds both in scratch databases and reports the drift.
 *
 * It is scaffolding for the schema reconciliation work: delete it once that is complete.
 */
class EraSchemaParity extends Command
{
    /**
     * @var string
     */
    protected $signature = 'eracms:schema-parity';

    /**
     * @var string
     */
    protected $description = 'Compare the schema built by the migrations with the one shipped in db/era_install.sql';

    private const DUMP_CONNECTION = 'schema_parity_dump';

    private const MIGRATIONS_CONNECTION = 'schema_parity_migrations';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:schema-parity cannot run in a production environment.');

            return self::FAILURE;
        }

        if (Config::get('database.default') !== 'mysql') {
            $this->error('eracms:schema-parity needs the mysql connection: the dump can only be loaded into MySQL.');

            return self::FAILURE;
        }

        $dumpPath = base_path('db/era_install.sql');

        if (! file_exists($dumpPath)) {
            $this->error("The dump was not found at [$dumpPath].");

            return self::FAILURE;
        }

        $applicationDatabase = Config::get('database.connections.mysql.database');

        if (! is_string($applicationDatabase) || $applicationDatabase === '') {
            $this->error('The mysql connection has no database configured: there is nothing to derive the scratch database names from.');

            return self::FAILURE;
        }

        $databases = [
            self::DUMP_CONNECTION => $applicationDatabase.'_parity_dump',
            self::MIGRATIONS_CONNECTION => $applicationDatabase.'_parity_migrations',
        ];

        /** The scratch databases are dropped and rebuilt, so never touch one that is already there: it is somebody else's. */
        foreach ($databases as $database) {
            if (DB::select('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$database]) !== []) {
                $this->error("The database [$database] already exists and this command would drop it. Remove it by hand, or point the application at a differently named database, then rerun.");

                return self::FAILURE;
            }
        }

        try {
            foreach ($databases as $connection => $database) {
                $this->registerScratchConnection($connection, $database);
            }

            $this->info('Loading the dump...');
            DB::connection(self::DUMP_CONNECTION)->unprepared(file_get_contents($dumpPath));

            $this->info('Running the migrations...');

            if ($this->callSilent('migrate', ['--database' => self::MIGRATIONS_CONNECTION, '--force' => true]) !== self::SUCCESS) {
                $this->error('The migrations failed, so there is no schema to compare. Run [php artisan migrate] to see the error.');

                return self::FAILURE;
            }

            $comparison = new SchemaComparison(
                DB::connection(self::DUMP_CONNECTION),
                DB::connection(self::MIGRATIONS_CONNECTION),
            );

            foreach ($comparison->nonstandardActivationColumns() as $column) {
                $this->warn("Nonstandard activation column [$column]; use is_active.");
            }

            $this->reportStructuralDifferences($comparison);
            $this->reportCosmeticDifferences($comparison);

            return $comparison->hasStructuralDifferences() ? self::FAILURE : self::SUCCESS;
        } finally {
            foreach ($databases as $connection => $database) {
                $this->dropScratchDatabase($connection, $database);
            }
        }
    }

    private function registerScratchConnection(string $connection, string $database): void
    {
        DB::statement("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        Config::set(
            "database.connections.$connection",
            ['database' => $database] + Config::get('database.connections.mysql')
        );

        DB::purge($connection);
    }

    private function dropScratchDatabase(string $connection, string $database): void
    {
        try {
            DB::purge($connection);
            DB::statement("DROP DATABASE IF EXISTS `$database`");
        } catch (Throwable $exception) {
            $this->warn("Could not drop the scratch database [$database]: ".$exception->getMessage());
        }
    }

    private function reportStructuralDifferences(SchemaComparison $comparison): void
    {
        $this->newLine();
        $this->line('<options=bold>Structural differences</>');

        if (! $comparison->hasStructuralDifferences()) {
            $this->info('None: every table, column and key matches.');

            return;
        }

        foreach ($comparison->tablesOnlyInDump() as $table) {
            $this->line("  <fg=red>$table</> — in the dump, no migration creates it");
        }

        foreach ($comparison->tablesOnlyInMigrations() as $table) {
            $this->line("  <fg=red>$table</> — created by the migrations, missing from the dump");
        }

        foreach ($comparison->structuralDifferences() as $table => $difference) {
            $this->line("  <fg=yellow>$table</>");

            foreach ($difference['onlyInDump'] as $definition) {
                $this->line("    dump only       $definition");
            }

            foreach ($difference['onlyInMigrations'] as $definition) {
                $this->line("    migrations only $definition");
            }

            foreach ($difference['changed'] as $pair) {
                $this->line("    dump            {$pair['dump']}");
                $this->line("    migrations      {$pair['migrations']}");
            }
        }
    }

    private function reportCosmeticDifferences(SchemaComparison $comparison): void
    {
        $this->newLine();
        $this->line('<options=bold>Charset, collation and engine differences</>');

        if (! $comparison->hasCosmeticDifferences()) {
            $this->info('None.');

            return;
        }

        foreach ($comparison->cosmeticDifferences() as $table => $attributes) {
            $summary = [];

            foreach ($attributes as $attribute => $pair) {
                $summary[] = "$attribute ".$this->describeValue($pair['dump']).' → '.$this->describeValue($pair['migrations']);
            }

            $this->line("  <fg=yellow>$table</> — ".implode(', ', $summary));
        }
    }

    /**
     * MySQL omits COLLATE from `SHOW CREATE TABLE` when the collation is the charset's default.
     */
    private function describeValue(string $value): string
    {
        return $value === '' ? 'the charset default' : $value;
    }
}
