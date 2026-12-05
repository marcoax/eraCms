<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\Traits\WritesEnvironmentFile;
use App\eraCms\Domain\Website\Capability;
use Illuminate\Console\Command;

class EraConfigure extends Command
{
    use WritesEnvironmentFile;

    /**
     * @var string
     */
    protected $signature = 'eracms:configure';

    /**
     * @var string
     */
    protected $description = 'Configure the website Capabilities and languages via environment variables';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:configure cannot run in a production environment.');

            return self::FAILURE;
        }

        $capabilities = [];

        foreach (Capability::cases() as $capability) {
            $capabilities[$capability->value] = $this->requiredCapabilitiesAnsweredYes($capability, $capabilities)
                && $this->confirm($capability->question(), $capability->configured());
        }

        $languages = $this->confirm('Enable multiple languages?', ! config('laravellocalization.hideDefaultLocaleInURL'));

        if (! $this->confirm('Save this configuration?', true)) {
            $this->warn('Configuration was not changed.');

            return self::SUCCESS;
        }

        $environment = ['ERACMS_LANG_ENABLED' => $languages];

        foreach (Capability::cases() as $capability) {
            $environment[$capability->envKey()] = $capabilities[$capability->value];
        }

        foreach ($environment as $key => $value) {
            if (! $this->writeEnv($key, $value ? 'true' : 'false')) {
                $this->error("The {$key} value could not be saved. Ensure the environment file exists and is writable.");

                return self::FAILURE;
            }
        }

        config()->set('eraCms.capabilities', $capabilities);

        if ($this->call('config:clear') !== self::SUCCESS) {
            $this->error('The configuration was saved, but the configuration cache could not be cleared.');

            return self::FAILURE;
        }

        $this->info('Configuration saved.');

        return self::SUCCESS;
    }

    /**
     * A Capability whose required one was answered no is not asked: it is saved as off.
     *
     * @param  array<string, bool>  $answers
     */
    private function requiredCapabilitiesAnsweredYes(Capability $capability, array $answers): bool
    {
        foreach ($capability->requires() as $required) {
            if (! ($answers[$required->value] ?? false)) {
                return false;
            }
        }

        return true;
    }
}
