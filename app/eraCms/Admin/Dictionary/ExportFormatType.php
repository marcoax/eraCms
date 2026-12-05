<?php

namespace App\eraCms\Admin\Dictionary;

use Maatwebsite\Excel\Excel;

/**
 * The file formats the admin list export can be downloaded in.
 *
 * The route constraint, the filename, the Laravel Excel writer and the export
 * dropdown all read the format from here, so none of them restates it.
 */
enum ExportFormatType: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';

    public function extension(): string
    {
        return $this->value;
    }

    public function writerType(): string
    {
        return match ($this) {
            self::Csv => Excel::CSV,
            self::Xlsx => Excel::XLSX,
        };
    }

    public function mimeType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        };
    }

    public function translationKey(): string
    {
        return 'admin.export.format.'.$this->value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
