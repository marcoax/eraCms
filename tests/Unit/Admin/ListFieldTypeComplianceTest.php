<?php

namespace Tests\Unit\Admin;

use App\eraCms\Admin\Dictionary\ListFieldType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A list column type that no `ListFieldType` case names fails when the list data is built, so every
 * type written under a section's `field` must have a case. The `field_searchable` and
 * `field_exportable` lists speak a different vocabulary and are not checked here.
 */
class ListFieldTypeComplianceTest extends TestCase
{
    #[Test]
    public function every_configured_list_column_type_has_a_case(): void
    {
        $sections = require __DIR__.'/../../../config/eraCms/admin/list.php';

        foreach ($sections['section'] as $name => $section) {
            foreach ($section['field'] ?? [] as $alias => $field) {
                if (! is_array($field)) {
                    continue;
                }

                $this->assertNotNull(
                    ListFieldType::tryFrom($field['type'] ?? ''),
                    "Section `{$name}` column `{$alias}` declares a type with no ListFieldType case.",
                );
            }
        }
    }
}
