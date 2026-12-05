<?php

namespace App\eraCms\Searchable;

use App\eraCms\Domain\Admin\AdminSectionConfig;

class WithRelationService
{
    public function __construct(protected AdminSectionConfig $section) {}

    public function handle(string $property): array
    {
        $relations = $this->section->configuredRelations();
        $relationsFromFields = $this->section->fieldRelations($property);

        return array_filter(array_unique(array_merge($relations, $relationsFromFields)));
    }
}
