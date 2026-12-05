<?php

namespace Tests\Feature\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The suggest configuration names columns, and nothing validates them at runtime:
 * a typo in `value`, `caption`, `searchFields` or a `filter` key only surfaces as
 * a "column not found" when an operator types in the box. This test reads the
 * whole list configuration and checks those names against the schema instead.
 */
class AdminSuggestConfigurationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_configured_suggest_field_names_existing_columns(): void
    {
        $checked = 0;

        foreach ((array) config('eraCms.admin.list.section') as $section => $config) {
            foreach ((array) data_get($config, 'field_searchable', []) as $field => $fieldConfig) {
                if (! is_array($fieldConfig) || data_get($fieldConfig, 'type') !== 'suggest') {
                    continue;
                }

                $this->assertSuggestFieldColumnsExist((string) $section, (string) $field, $fieldConfig, $config);
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked, 'No suggest field found in the list configuration.');
    }

    /**
     * @param  array<string, mixed>  $fieldConfig
     * @param  array<string, mixed>  $sectionConfig
     */
    private function assertSuggestFieldColumnsExist(string $section, string $field, array $fieldConfig, array $sectionConfig): void
    {
        $model = getModelFromString((string) data_get($fieldConfig, 'model', data_get($sectionConfig, 'model')));

        $caption = (string) data_get($fieldConfig, 'caption', '');
        $columns = [(string) data_get($fieldConfig, 'value', $model->getKeyName()), $caption];
        $columns = array_merge($columns, array_map('strval', (array) data_get($fieldConfig, 'searchFields', [])));

        // A filter is applied to the base table, so its keys cannot name a translated column.
        $columns = array_merge($columns, array_keys((array) data_get($fieldConfig, 'filter', [])));

        foreach (array_unique(array_filter($columns)) as $column) {
            $this->assertTrue(
                $this->hasColumn($model, (string) $column, translated: (string) $column === $caption),
                "[{$section}.{$field}] the column [{$column}] does not exist on [".$model::class.'].',
            );
        }
    }

    /**
     * A translated caption lives in the translation table, and only a caption may.
     */
    private function hasColumn(Model $model, string $column, bool $translated): bool
    {
        if ($translated && property_exists($model, 'translatedAttributes') && in_array($column, $model->translatedAttributes, true)) {
            return Schema::hasColumn($model->translations()->getRelated()->getTable(), $column);
        }

        return Schema::hasColumn($model->getTable(), $column);
    }
}
