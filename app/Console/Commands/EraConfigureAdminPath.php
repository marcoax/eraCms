<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\Traits\WritesEnvironmentFile;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class EraConfigureAdminPath extends Command
{
    use WritesEnvironmentFile;

    /**
     * @var string
     */
    protected $signature = 'eracms:configure-admin-path';

    /**
     * @var string
     */
    protected $description = 'Configure the Admin Path (ERACMS_ADMIN_PATH in .env)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:configure-admin-path cannot run in a production environment.');

            return self::FAILURE;
        }

        $this->line('Current Admin Path: '.config('eraCms.admin.option.path'));

        $suggestedPath = 'admin-'.Str::lower(Str::random(8));
        $path = $this->ask('Admin Path', $suggestedPath) ?: $suggestedPath;

        if (Str::length($path) < 8 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $path)) {
            $this->error('Path must be at least 8 characters and contain only lowercase letters, numbers and single hyphens.');

            return self::FAILURE;
        }

        if (! $this->confirm('Save this Admin Path?')) {
            $this->warn('Admin Path was not changed.');

            return self::FAILURE;
        }

        if (! $this->writeEnv('ERACMS_ADMIN_PATH', $path)) {
            $this->error('The environment file could not be updated. Ensure it exists and is writable.');

            return self::FAILURE;
        }

        config()->set('eraCms.admin.option.path', $path);

        if ($this->call('config:clear') !== self::SUCCESS) {
            $this->error('The Admin Path was saved, but the configuration cache could not be cleared.');

            return self::FAILURE;
        }

        $this->info('Administration address: '.url($path));

        return self::SUCCESS;
    }
}
