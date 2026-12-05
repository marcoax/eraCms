<?php

namespace App\Console\Commands\Support\ModuleBuilder;

/**
 * What `eracms:make-module` would write: the files it creates and the new content of the shared files it inserts into.
 */
final readonly class ModulePlan
{
    /**
     * @param  list<ModuleField>  $fields  the spec fields, with the related key types resolved
     * @param  array<string, string>  $creates  relative path => content
     * @param  array<string, string>  $modifies  relative path => content after the insertion
     * @param  list<array{locale: string, key: string, label: string}>  $labels  the field labels the language files were missing
     */
    public function __construct(
        public ModuleSpec $spec,
        public array $fields,
        public array $creates,
        public array $modifies,
        public array $labels = [],
    ) {}

    /**
     * @return array{entity: string, table: string, section: string, group: string, roles: list<string>, create: list<string>, modify: list<string>, columns: list<array{name: string, type: string, nullable: bool, default: string|null}>, form: list<array{field: string, object: string, required: bool}>, labels: list<array{locale: string, key: string, label: string}>, published_filter: string|null, defaults: array<string, string>}
     */
    public function toArray(): array
    {
        $spec = $this->spec;
        $defaults = [];

        foreach ($spec->defaulted as $key) {
            $defaults[$key] = match ($key) {
                'section' => $spec->section,
                'builder' => 'EraCmsBuilder',
                'order_by' => "$spec->orderBy $spec->orderDirection",
                default => '',
            };
        }

        return [
            'entity' => $spec->entity,
            'table' => $spec->table(),
            'section' => $spec->sectionKey(),
            'group' => $spec->section,
            'roles' => $spec->roles,
            'create' => array_keys($this->creates),
            'modify' => array_keys($this->modifies),
            'columns' => [
                ['name' => 'id', 'type' => 'id', 'nullable' => false, 'default' => null],
                ...array_map(fn (ModuleField $field): array => ['name' => $field->column(), 'type' => $field->type->value, 'nullable' => $field->nullable, 'default' => null], $this->fields),
                ['name' => 'is_active', 'type' => 'boolean', 'nullable' => false, 'default' => '1'],
                ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => true, 'default' => null],
                ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => true, 'default' => null],
            ],
            'form' => [
                ...array_map(fn (ModuleField $field): array => ['field' => $field->column(), 'object' => $field->planFormObject(), 'required' => $field->required], $this->fields),
                ['field' => 'is_active', 'object' => 'CheckBoxObject', 'required' => false],
            ],
            'labels' => $this->labels,
            'published_filter' => $spec->filtersByPublicationDate ? $spec->entity.'Builder::published() uses FiltersByPublicationDate on published_at' : null,
            'defaults' => $defaults,
        ];
    }
}
