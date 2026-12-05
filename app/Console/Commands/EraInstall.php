<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\Traits\DetectsDeclaredProduction;
use Dotenv\Exception\ExceptionInterface as DotenvException;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EraInstall extends Command
{
    use DetectsDeclaredProduction;

    /**
     * @var string
     */
    protected $signature = 'eracms:install
                            {--force : Reinstall over an existing database without confirmation}';

    /**
     * @var string
     */
    protected $description = 'Create .env when missing, configure the database connection, install the database, configure the Password Policy and the application features, choose the visible Dashboard Groups, create the First Administrator, configure the Admin Path and the CORS origins, and run the final diagnostic check';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $declaredEnvironment = Env::get('APP_ENV');

        // Without .env and without a declared APP_ENV, Laravel assumes production: only a declared environment can block here.
        if ($this->productionIsDeclared() || ($declaredEnvironment !== null && $this->getLaravel()->isProduction())) {
            return $this->refuseProduction();
        }

        $firstInstallation = ! is_file($this->getLaravel()->environmentFilePath());

        if ($firstInstallation && ! $this->createEnvironmentFile()) {
            return self::FAILURE;
        }

        if ($this->getLaravel()->isProduction()) {
            return $this->refuseProduction();
        }

        if ($firstInstallation && $this->call('eracms:configure-database') !== self::SUCCESS) {
            $this->error('Installation incomplete. Resolve the error, then retry with [php artisan eracms:configure-database].');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');

        if (! $this->canSeedDatabase($force)) {
            return self::FAILURE;
        }

        $stepsBeforeDashboardGroups = [
            'eracms:seed' => $force ? ['--force' => true] : [],
            'eracms:configure-password-min-length' => [],
            'eracms:configure' => [],
        ];
        $stepsAfterDashboardGroups = [
            'eracms:create-admin' => [],
            'eracms:configure-admin-path' => [],
            'eracms:configure-cors-origins' => [],
        ];

        if (! $this->callSteps($stepsBeforeDashboardGroups)) {
            return self::FAILURE;
        }

        if (! $this->chooseVisibleDashboardGroups()) {
            $remaining = implode(', ', array_map(fn (string $step): string => "[php artisan {$step}]", [...array_keys($stepsAfterDashboardGroups), 'doctor']));
            $this->error("Then run, in order: {$remaining}.");

            return self::FAILURE;
        }

        if (! $this->callSteps($stepsAfterDashboardGroups)) {
            return self::FAILURE;
        }

        if ($this->call('doctor') !== self::SUCCESS) {
            $this->error('Installation steps completed, but diagnostic checks failed. Resolve the reported issues, then rerun [php artisan doctor].');

            return self::FAILURE;
        }

        $this->info('eraCms installed successfully.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array<string, bool>>  $steps  command name => arguments
     */
    private function callSteps(array $steps): bool
    {
        foreach ($steps as $step => $arguments) {
            if ($this->call($step, $arguments) !== self::SUCCESS) {
                $this->error("Installation incomplete. Resolve the error, then retry with [php artisan {$step}].");

                return false;
            }
        }

        return true;
    }

    /**
     * Fails closed: a table listing that cannot complete stops the install, since the seed would otherwise run without the check.
     * Without a schema, MySQL lists the tables of every database on the server, not only those of the configured one.
     */
    private function canSeedDatabase(bool $force): bool
    {
        try {
            if ($force) {
                DB::connection()->getPdo();

                return true;
            }

            $hasTables = Schema::getTables(DB::connection()->getSchemaBuilder()->getCurrentSchemaListing()) !== [];
        } catch (Throwable) {
            $this->error('The configured database could not be read. Check the connection in .env, then retry.');

            return false;
        }

        if ($hasTables) {
            $this->refuseExistingDatabase();
        }

        return ! $hasTables;
    }

    /**
     * Only a local, interactive run asks: list.php is committed, so the choice reaches production with the code.
     */
    private function chooseVisibleDashboardGroups(): bool
    {
        if (! $this->getLaravel()->isLocal() || ! $this->input->isInteractive()) {
            return true;
        }

        return $this->callSteps(['eracms:configure-dashboard-groups' => []]);
    }

    private function refuseProduction(): int
    {
        $this->error('eracms:install cannot run in a production environment.');

        return self::FAILURE;
    }

    private function refuseExistingDatabase(): int
    {
        $this->error('eraCms is already installed. The guided installer never overwrites an existing database.');

        return self::FAILURE;
    }

    /**
     * Copies .env.example to a missing .env, never over an existing file, then makes its values and a new APP_KEY effective in this run.
     */
    private function createEnvironmentFile(): bool
    {
        $laravel = $this->getLaravel();
        $templatePath = $laravel->environmentPath().DIRECTORY_SEPARATOR.'.env.example';
        $template = is_file($templatePath) ? @file_get_contents($templatePath) : false;

        if ($template === false) {
            $this->error('The .env file is missing and no readable .env.example template was found to create it.');

            return false;
        }

        try {
            $templateEnvironment = $this->declaredEnvironmentOf($template);
        } catch (DotenvException) {
            $this->error('The .env file is missing and the .env.example template is not a valid environment file.');

            return false;
        }

        if (blank($templateEnvironment) || $templateEnvironment === 'production') {
            $this->error('The .env file is missing and the .env.example template sets a production APP_ENV: .env was not created. Set a non-production APP_ENV in the template, then retry.');

            return false;
        }

        $handle = @fopen($laravel->environmentFilePath(), 'x');

        if ($handle === false) {
            $this->error('The .env file could not be created. Ensure its directory is writable.');

            return false;
        }

        $written = fwrite($handle, $template);
        fclose($handle);

        if ($written !== strlen($template)) {
            @unlink($laravel->environmentFilePath());
            $this->error('The .env file could not be written. Ensure its directory is writable.');

            return false;
        }

        new LoadEnvironmentVariables()->bootstrap($laravel);
        $this->reloadConfiguration($laravel);
        $this->info('.env created from .env.example.');

        if (blank(config('app.key')) && $this->call('key:generate') !== self::SUCCESS) {
            $this->error('.env was created, but APP_KEY could not be generated. Run [php artisan key:generate], then retry.');

            return false;
        }

        return true;
    }

    /**
     * Loads the configuration files again into the repository already in use, so the services holding it see the new .env values.
     */
    private function reloadConfiguration(Application $laravel): void
    {
        $configuration = new Repository;
        $loader = new class extends LoadConfiguration
        {
            public function loadInto(Application $laravel, Repository $configuration): void
            {
                $this->loadConfigurationFiles($laravel, $configuration);
            }
        };

        $loader->loadInto($laravel, $configuration);
        config()->set($configuration->all());
        $laravel->detectEnvironment(static fn (): string => (string) config('app.env', 'production'));
    }
}
