<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\Traits\WritesEnvironmentFile;
use App\eraCms\Tools\PasswordRules;
use Illuminate\Console\Command;

class EraConfigurePasswordMinLength extends Command
{
    use WritesEnvironmentFile;

    /**
     * @var string
     */
    protected $signature = 'eracms:configure-password-min-length';

    /**
     * @var string
     */
    protected $description = 'Configure the minimum password length (ERACMS_PASSWORD_MIN_LENGTH in .env)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:configure-password-min-length cannot run in a production environment.');

            return self::FAILURE;
        }

        $currentLength = PasswordRules::minLength();

        $this->line('Current minimum password length: '.$currentLength);

        $answer = $this->ask('Minimum password length', (string) $currentLength);
        $length = filter_var($answer ?? $currentLength, FILTER_VALIDATE_INT);

        if ($length === false || $length < PasswordRules::MIN_LENGTH_FLOOR) {
            $this->error('Minimum password length must be at least '.PasswordRules::MIN_LENGTH_FLOOR.' characters.');

            return self::FAILURE;
        }

        if (! $this->confirm('Save this minimum password length?')) {
            $this->warn('Minimum password length was not changed.');

            return self::SUCCESS;
        }

        if (! $this->writeEnv('ERACMS_PASSWORD_MIN_LENGTH', (string) $length)) {
            $this->error('The environment file could not be updated. Ensure it exists and is writable.');

            return self::FAILURE;
        }

        config()->set('eraCms.security.password_min_length', $length);

        if ($this->call('config:clear') !== self::SUCCESS) {
            $this->error('The minimum password length was saved, but the configuration cache could not be cleared.');

            return self::FAILURE;
        }

        $this->info('Passwords must now be at least '.$length.' characters long.');

        return self::SUCCESS;
    }
}
