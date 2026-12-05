<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EraFeatureFlagsConfigTest extends TestCase
{
    /**
     * The values each overridden variable had before the test, keyed by name.
     *
     * @var array<string, array{putenv: string|false, env: string|null, server: string|null}>
     */
    private array $originalEnvironment = [];

    protected function tearDown(): void
    {
        foreach ($this->originalEnvironment as $key => $original) {
            if ($original['putenv'] === false) {
                putenv($key);
            } else {
                putenv("{$key}={$original['putenv']}");
            }
            $this->restoreSuperglobal($_ENV, $key, $original['env']);
            $this->restoreSuperglobal($_SERVER, $key, $original['server']);
        }

        parent::tearDown();
    }

    /**
     * Sets the variable in every source Laravel's env() reads, so a value
     * exported by the caller cannot win over the test's.
     */
    private function setEnvironment(string $key, ?string $value): void
    {
        $this->originalEnvironment[$key] ??= [
            'putenv' => getenv($key),
            'env' => $_ENV[$key] ?? null,
            'server' => $_SERVER[$key] ?? null,
        ];

        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);

            return;
        }

        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    /**
     * @param  array<string, mixed>  $superglobal
     */
    private function restoreSuperglobal(array &$superglobal, string $key, ?string $original): void
    {
        if ($original === null) {
            unset($superglobal[$key]);
        } else {
            $superglobal[$key] = $original;
        }
    }

    #[Test]
    public function languages_enabled_by_default_keeps_all_locales_and_url_prefixes(): void
    {
        $config = require config_path('laravellocalization.php');

        $this->assertSame(['en', 'it'], array_keys($config['supportedLocales']));
        $this->assertFalse($config['hideDefaultLocaleInURL']);
    }

    #[Test]
    public function languages_disabled_collapses_supported_locales_to_the_default_and_hides_the_url_prefix(): void
    {
        $this->setEnvironment('ERACMS_LANG_ENABLED', 'false');

        $config = require config_path('laravellocalization.php');

        $this->assertSame([config('app.locale')], array_keys($config['supportedLocales']));
        $this->assertTrue($config['hideDefaultLocaleInURL']);
    }

    #[Test]
    public function all_capabilities_are_enabled_when_their_environment_variables_are_absent(): void
    {
        foreach (['ERACMS_RESERVED_AREA', 'ERACMS_STORE_ENABLED', 'ERACMS_NEWSLETTER', 'ERACMS_CONTACT_FORM', 'ERACMS_USER_API'] as $key) {
            $this->setEnvironment($key, null);
        }

        $capabilities = require config_path('eraCms/capabilities.php');

        foreach (['reserved-area', 'store', 'newsletter', 'contact-form', 'user-api'] as $name) {
            $this->assertTrue($capabilities[$name], $name);
        }
    }

    #[Test]
    #[TestWith(['ERACMS_RESERVED_AREA', 'reserved-area'])]
    #[TestWith(['ERACMS_STORE_ENABLED', 'store'])]
    #[TestWith(['ERACMS_NEWSLETTER', 'newsletter'])]
    #[TestWith(['ERACMS_CONTACT_FORM', 'contact-form'])]
    #[TestWith(['ERACMS_USER_API', 'user-api'])]
    public function each_capability_switch_drives_its_capability_key(string $envKey, string $capability): void
    {
        $this->setEnvironment($envKey, 'false');
        $disabled = require config_path('eraCms/capabilities.php');
        $this->assertFalse($disabled[$capability]);

        $this->setEnvironment($envKey, 'true');
        $enabled = require config_path('eraCms/capabilities.php');
        $this->assertTrue($enabled[$capability]);
    }
}
