<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\Traits\WritesEnvironmentFile;
use Illuminate\Console\Command;

class EraConfigureCorsOrigins extends Command
{
    use WritesEnvironmentFile;

    /**
     * @var string
     */
    protected $signature = 'eracms:configure-cors-origins';

    /**
     * @var string
     */
    protected $description = 'Configure the origins allowed to call the API from a browser (CORS_ALLOWED_ORIGINS in .env)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:configure-cors-origins cannot run in a production environment.');

            return self::FAILURE;
        }

        /** @var list<string> $currentOrigins */
        $currentOrigins = config('cors.allowed_origins');

        $this->line('Current CORS origins: '.($currentOrigins === [] ? 'none' : implode(', ', $currentOrigins)));

        $answer = $this->ask('CORS origins, comma-separated (empty for none)', implode(',', $currentOrigins));
        $origins = array_values(array_filter(array_map('trim', explode(',', (string) $answer))));

        foreach ($origins as $origin) {
            if (! preg_match('#^https?://[a-z0-9]+(?:[.-][a-z0-9]+)*(?::[0-9]{1,5})?$#i', $origin)) {
                $this->error("Invalid origin [{$origin}]. Use scheme://host[:port], without path or trailing slash.");

                return self::FAILURE;
            }
        }

        if (! $this->confirm('Save these CORS origins?')) {
            $this->warn('CORS origins were not changed.');

            return self::SUCCESS;
        }

        if (! $this->writeEnv('CORS_ALLOWED_ORIGINS', implode(',', $origins))) {
            $this->error('The environment file could not be updated. Ensure it exists and is writable.');

            return self::FAILURE;
        }

        config()->set('cors.allowed_origins', $origins);

        if ($this->call('config:clear') !== self::SUCCESS) {
            $this->error('The CORS origins were saved, but the configuration cache could not be cleared.');

            return self::FAILURE;
        }

        $this->info('CORS origins: '.($origins === [] ? 'none' : implode(', ', $origins)));

        return self::SUCCESS;
    }
}
