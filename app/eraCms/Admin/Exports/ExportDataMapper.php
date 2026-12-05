<?php

namespace App\eraCms\Admin\Exports;

readonly class ExportDataMapper
{
    private const TYPE_TEXT = 'text';

    private const TYPE_RELATION = 'relation';

    private const TYPE_INTEGER = 'integer';

    private const TYPE_DATETIME = 'datetime';

    private const TYPE_DATE = 'date';

    public function __construct(private array $fields) {}

    public function transformData($item): array
    {
        $dataArray = [];
        foreach ($this->fields as $field) {
            $fieldHandler = $this->getFieldHandler($field['type']);
            if ($fieldHandler) {
                $dataArray[] = $this->$fieldHandler($item, $field);
            }
        }

        return $dataArray;
    }

    private function getFieldHandler($type): ?string
    {
        $fieldHandlersMap = [
            self::TYPE_TEXT => 'handleTextField',
            self::TYPE_RELATION => 'handleRelationField',
            self::TYPE_INTEGER => 'handleIntegerField',
            self::TYPE_DATETIME => 'handleDateTimeField',
            self::TYPE_DATE => 'handleDateField',
        ];

        return $fieldHandlersMap[$type] ?? null;
    }

    private function getFieldName($field)
    {
        return $field['field'];
    }

    private function handleTextField($item, $field): string
    {
        return (string) $item->{$this->getFieldName($field)};
    }

    private function handleRelationField($item, $field): string
    {
        return $item->{$field['relation']}->{$this->getFieldName($field)} ?? '';
    }

    private function handleIntegerField($item, $field)
    {
        return (int) $item->{$this->getFieldName($field)};
    }

    private function handleDateTimeField($item, $field)
    {
        return $item->{$this->getFieldName($field)}->format('m-d-Y h:m');
    }

    private function handleDateField($item, $field)
    {
        return $item->{$this->getFieldName($field)}->format('m-d-Y');
    }
}
