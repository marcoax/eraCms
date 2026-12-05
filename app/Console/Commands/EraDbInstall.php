<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EraDbInstall extends Command
{
    /**
     * /**
     * Seed the application's database.
     *
     *
     * @var string
     */
    protected $signature = 'eracms:seed
                            {--force : Overwrite an existing database without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the eraCms seed from era_install.sql file located in the db folder';

    protected string $seed_file = 'era_install.sql';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:seed cannot run in a production environment.');

            return self::FAILURE;
        }

        $db_name = DB::connection()->getDatabaseName();
        $app_name = config('app.name');
        $seed_file_path = $this->getSeedPath();

        if (! file_exists($seed_file_path)) {
            $this->line('');
            $this->error($this->seed_file.' file non found');
            $this->line('');

            return 1;
        }

        if ($this->checkIfDbIsAlreadyInstalled() && ! $this->option('force')) {
            if (! $this->confirm($db_name.' db already exists, overwritten?')) {
                $this->info($db_name.' db not updated!');

                return 0;
            }
        }

        $this->info("Reading [$this->seed_file] file....");
        // import db
        DB::unprepared(file_get_contents($seed_file_path));

        $this->line('');
        $this->warn($app_name.' db installed successfully!');

        return self::SUCCESS;
    }

    public function checkIfDbIsAlreadyInstalled(): bool
    {
        return Schema::hasTable('users');
    }

    public function getSeedPath(): string
    {
        return __DIR__.'/../../../db/'.$this->seed_file;
    }
}
