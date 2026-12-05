<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EnvToConfigComplianceTest extends TestCase
{
    public function test_no_env_calls_in_app_directory(): void
    {
        $appPath = __DIR__.'/../../app';
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($appPath, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        $violations = [];
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $content = file_get_contents($file->getPathname());
            if (preg_match('/\benv\s*\(/', $content)) {
                $violations[] = str_replace(realpath($appPath).'/', '', $file->getPathname());
            }
        }

        $this->assertEmpty(
            $violations,
            'env() found in app code (use config() instead): '.implode(', ', $violations)
        );
    }
}
