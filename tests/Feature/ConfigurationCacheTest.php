<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConfigurationCacheTest extends TestCase
{
    #[Test]
    public function contact_form_uses_the_static_recaptcha_rule(): void
    {
        $this->assertSame(
            ['recaptcha'],
            config('eraCms.website.form_validation.contacts.captcha_token'),
        );
    }

    #[Test]
    public function configuration_can_be_cached(): void
    {
        $cachePath = tempnam(sys_get_temp_dir(), 'eracms-config-');
        $this->assertNotFalse($cachePath);
        $sharedCachePath = $this->app->getCachedConfigPath();
        $sharedCache = is_file($sharedCachePath) ? file_get_contents($sharedCachePath) : null;

        try {
            unlink($cachePath);

            $result = Process::path(base_path())
                ->env(['APP_CONFIG_CACHE' => $cachePath])
                ->run([
                    PHP_BINARY,
                    'artisan',
                    'config:cache',
                    '--no-ansi',
                    '--no-interaction',
                ]);

            $this->assertSame(0, $result->exitCode(), $result->errorOutput().$result->output());
            $this->assertFileExists($cachePath);
        } finally {
            try {
                $result = Process::path(base_path())
                    ->env(['APP_CONFIG_CACHE' => $cachePath])
                    ->run([
                        PHP_BINARY,
                        'artisan',
                        'config:clear',
                        '--no-ansi',
                        '--no-interaction',
                    ]);

                $this->assertSame(0, $result->exitCode(), $result->errorOutput().$result->output());
                $this->assertFileDoesNotExist($cachePath);
            } finally {
                if (is_file($cachePath)) {
                    unlink($cachePath);
                }
            }
        }

        $this->assertSame(
            $sharedCache,
            is_file($sharedCachePath) ? file_get_contents($sharedCachePath) : null,
            'The shared configuration cache must remain unchanged.',
        );
    }
}
