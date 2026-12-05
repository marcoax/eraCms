<?php

namespace Tests\Unit\Admin;

use App\eraCms\Admin\Dictionary\SearchFieldType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A searchable field type that no `SearchFieldType` case names fails when the search bar renders,
 * so every type written under a section's `field_searchable` must have a case.
 */
class SearchFieldTypeComplianceTest extends TestCase
{
    #[Test]
    public function every_configured_searchable_field_type_has_a_case(): void
    {
        $sections = require __DIR__.'/../../../config/eraCms/admin/list.php';

        foreach ($sections['section'] as $name => $section) {
            foreach ($section['field_searchable'] ?? [] as $key => $field) {
                $this->assertNotNull(
                    SearchFieldType::tryFrom($field['type'] ?? ''),
                    "Section `{$name}` searchable field `{$key}` declares a type with no SearchFieldType case.",
                );
            }
        }
    }
}
