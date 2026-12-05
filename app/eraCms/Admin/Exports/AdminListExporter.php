<?php

namespace App\eraCms\Admin\Exports;

use App\eraCms\Admin\Dictionary\ExportFormatType;
use App\eraCms\Builders\AdminUserBuilder;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Searchable\SearchService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class AdminListExporter implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    use Exportable;

    private AdminSectionConfig $config;

    private Model $model;

    public function __construct(
        AdminSectionContext $context,
        private Request $request,
        private ExportFormatType $format,
    ) {
        $this->config = $context->config;
        $this->section = $context->section;
        $this->model = new (getModelFromString($this->config->modelName()));
    }

    public string $section;

    public function fileName(): string
    {
        return $this->section.'-'.date('Y-m-d').'.'.$this->format->extension();
    }

    public function query(): Builder
    {
        $query = (new SearchService(model: $this->model, section: $this->config))->handle($this->request);

        if ($relations = $this->config->exportRelations()) {
            $query->with($relations);
        }

        if ($query instanceof AdminUserBuilder && ! cmsUserHasRole('su')) {
            $query->withoutSuperUsers();
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_column($this->config->exportableFields(), 'label');
    }

    /**
     * @return list<mixed>
     */
    public function map($row): array
    {
        $values = (new ExportDataMapper($this->config->exportableFields()))->transformData($row);

        if ($this->format !== ExportFormatType::Csv) {
            return $values;
        }

        return array_map(SafeCellValue::forCsv(...), $values);
    }

    /**
     * @param  mixed  $value
     */
    public function bindValue(Cell $cell, $value): bool
    {
        $fieldIndex = Coordinate::columnIndexFromString($cell->getColumn()) - 1;
        $field = array_values($this->config->exportableFields())[$fieldIndex] ?? null;

        if ($cell->getRow() > 1 && data_get($field, 'type') === 'integer') {
            $cell->setValueExplicit((int) $value, DataType::TYPE_NUMERIC);

            return true;
        }

        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return (new DefaultValueBinder)->bindValue($cell, $value);
    }
}
