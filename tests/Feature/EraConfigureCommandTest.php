<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EraConfigureCommandTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryEnvironmentFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryEnvironmentFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    #[Test]
    public function configure_writes_every_capability_and_the_languages_to_the_env_file(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");

        $this->artisan('eracms:configure')
            ->expectsConfirmation('Enable the reserved area?', 'yes')
            ->expectsConfirmation('Enable the store?', 'yes')
            ->expectsConfirmation('Enable the newsletter?', 'no')
            ->expectsConfirmation('Enable the contact form?', 'yes')
            ->expectsConfirmation('Enable the User API?', 'no')
            ->expectsConfirmation('Enable multiple languages?', 'no')
            ->expectsConfirmation('Save this configuration?', 'yes')
            ->expectsOutputToContain('Configuration saved.')
            ->assertExitCode(0);

        $contents = file_get_contents($envPath);
        $this->assertStringContainsString('ERACMS_RESERVED_AREA=true', $contents);
        $this->assertStringContainsString('ERACMS_STORE_ENABLED=true', $contents);
        $this->assertStringContainsString('ERACMS_NEWSLETTER=false', $contents);
        $this->assertStringContainsString('ERACMS_CONTACT_FORM=true', $contents);
        $this->assertStringContainsString('ERACMS_USER_API=false', $contents);
        $this->assertStringContainsString('ERACMS_LANG_ENABLED=false', $contents);
        $this->assertSame(
            ['reserved-area' => true, 'store' => true, 'newsletter' => false, 'contact-form' => true, 'user-api' => false],
            config('eraCms.capabilities'),
        );
    }

    #[Test]
    public function configure_skips_the_store_question_and_disables_it_when_the_reserved_area_is_off(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");

        $this->artisan('eracms:configure')
            ->expectsConfirmation('Enable the reserved area?', 'no')
            ->doesntExpectOutputToContain('Enable the store?')
            ->expectsConfirmation('Enable the newsletter?', 'yes')
            ->expectsConfirmation('Enable the contact form?', 'yes')
            ->expectsConfirmation('Enable the User API?', 'yes')
            ->expectsConfirmation('Enable multiple languages?', 'yes')
            ->expectsConfirmation('Save this configuration?', 'yes')
            ->assertExitCode(0);

        $contents = file_get_contents($envPath);
        $this->assertStringContainsString('ERACMS_RESERVED_AREA=false', $contents);
        $this->assertStringContainsString('ERACMS_STORE_ENABLED=false', $contents);
        $this->assertSame(
            ['reserved-area' => false, 'store' => false, 'newsletter' => true, 'contact-form' => true, 'user-api' => true],
            config('eraCms.capabilities'),
        );
    }

    #[Test]
    public function configure_leaves_the_environment_unchanged_when_cancelled(): void
    {
        $originalContents = "APP_NAME=eraCms\n";
        $envPath = $this->useTemporaryEnvironmentFile($originalContents);
        $capabilitiesBefore = config('eraCms.capabilities');

        $this->artisan('eracms:configure')
            ->expectsConfirmation('Enable the reserved area?', 'no')
            ->expectsConfirmation('Enable the newsletter?', 'no')
            ->expectsConfirmation('Enable the contact form?', 'no')
            ->expectsConfirmation('Enable the User API?', 'yes')
            ->expectsConfirmation('Enable multiple languages?', 'yes')
            ->expectsConfirmation('Save this configuration?', 'no')
            ->expectsOutputToContain('was not changed')
            ->assertExitCode(0);

        $this->assertSame($originalContents, file_get_contents($envPath));
        $this->assertSame($capabilitiesBefore, config('eraCms.capabilities'));
    }

    #[Test]
    public function configure_fails_without_modifying_configuration_when_the_env_file_is_missing(): void
    {
        $this->useTemporaryEnvironmentFile();
        $capabilitiesBefore = config('eraCms.capabilities');

        $this->artisan('eracms:configure')
            ->expectsConfirmation('Enable the reserved area?', 'no')
            ->expectsConfirmation('Enable the newsletter?', 'no')
            ->expectsConfirmation('Enable the contact form?', 'no')
            ->expectsConfirmation('Enable the User API?', 'yes')
            ->expectsConfirmation('Enable multiple languages?', 'yes')
            ->expectsConfirmation('Save this configuration?', 'yes')
            ->expectsOutputToContain('environment file')
            ->assertExitCode(1);

        $this->assertSame($capabilitiesBefore, config('eraCms.capabilities'));
    }

    #[Test]
    public function configure_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('eracms:configure')
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);
    }

    private function useTemporaryEnvironmentFile(?string $contents = null): string
    {
        $environmentDirectory = sys_get_temp_dir();
        $environmentFile = 'eracms_test_'.uniqid().'.env';
        $environmentPath = $environmentDirectory.'/'.$environmentFile;

        if ($contents !== null) {
            $this->assertNotFalse(file_put_contents($environmentPath, $contents));
        }

        $this->temporaryEnvironmentFiles[] = $environmentPath;
        $this->app->useEnvironmentPath($environmentDirectory);
        $this->app->loadEnvironmentFrom($environmentFile);

        return $environmentPath;
    }
}
