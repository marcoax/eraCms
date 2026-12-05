<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TailwindSourceConfigurationComplianceTest extends TestCase
{
    #[Test]
    public function source_directives_are_unique(): void
    {
        $sources = $this->sources();

        $this->assertSame(array_values(array_unique($sources)), $sources);
    }

    #[Test]
    public function source_directives_resolve_to_existing_paths(): void
    {
        $stylesheetDirectory = dirname($this->stylesheetPath());

        foreach ($this->sources() as $source) {
            $this->assertNotEmpty(
                glob($stylesheetDirectory.DIRECTORY_SEPARATOR.$source) ?: [],
                "Tailwind source [{$source}] does not resolve to an existing path."
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function sources(): array
    {
        $stylesheet = file_get_contents($this->stylesheetPath());
        $this->assertIsString($stylesheet);

        preg_match_all('/@source\s+["\']([^"\']+)["\'];/', $stylesheet, $matches);

        return $matches[1];
    }

    private function stylesheetPath(): string
    {
        return dirname(__DIR__, 2).'/resources/css/website/app.css';
    }
}
