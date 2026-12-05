<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Locks the Dashboard Group layout of config/eraCms/admin/list.php: every section names a
 * group declared under `groups`, and each group is one contiguous block, in `groups` order,
 * so the module generator appends a new section inside its group.
 */
class AdminDashboardGroupComplianceTest extends TestCase
{
    private const string LIST_CONFIG = __DIR__.'/../../config/eraCms/admin/list.php';

    #[Test]
    public function every_section_declares_a_group_and_each_group_is_one_contiguous_block(): void
    {
        $config = require self::LIST_CONFIG;

        $blocks = [];
        foreach ($config['section'] as $code => $section) {
            $this->assertArrayHasKey($section['section'] ?? '', $config['groups'], "Section [{$code}] has no declared Dashboard Group.");
            if (end($blocks) !== $section['section']) {
                $blocks[] = $section['section'];
            }
        }

        $this->assertSame(array_keys($config['groups']), $blocks, 'Each Dashboard Group must be one contiguous block, in groups order.');
    }
}
