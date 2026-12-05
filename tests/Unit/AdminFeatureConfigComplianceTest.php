<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Locks `.ai/rules/admin.md` "Per-section admin settings live in the section of list.php":
 * a feature config file under config/eraCms/admin holds only values shared by every section.
 */
class AdminFeatureConfigComplianceTest extends TestCase
{
    private const string CONFIG_PATH = __DIR__.'/../../config/eraCms/admin';

    /** @var list<string> */
    private const array PER_SECTION_KEYS = ['sections', 'roles'];

    /**
     * @return array<string, array{string}>
     */
    public static function featureConfigFiles(): array
    {
        $files = [];

        foreach (glob(self::CONFIG_PATH.'/*.php') ?: [] as $path) {
            if (basename($path) !== 'list.php') {
                $files[basename($path)] = [$path];
            }
        }

        return $files;
    }

    #[Test]
    #[DataProvider('featureConfigFiles')]
    public function feature_config_keeps_per_section_settings_in_list_php(string $path): void
    {
        $config = require $path;
        $sectionNames = array_keys((require self::CONFIG_PATH.'/list.php')['section']);
        $violations = [];

        foreach ($config as $key => $value) {
            if (in_array($key, self::PER_SECTION_KEYS, true)) {
                $violations[] = "'{$key}'";
            }

            if (is_array($value) && array_intersect(array_keys($value), $sectionNames) !== []) {
                $violations[] = "'{$key}' keyed by Admin Section";
            }
        }

        $this->assertSame(
            [],
            $violations,
            basename($path).' declares per-section settings; move them into the section in list.php.'
        );
    }
}
