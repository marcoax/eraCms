<?php

namespace App\eraCms\Admin\FormProcessing;

use Carbon\Carbon;

final class AdminFieldCaster
{
    private const string DEFAULT_DATE_FORMAT = 'Y-m-d';

    public function __construct(private readonly AdminFormWriteContext $context) {}

    public function castSubmittedFields(): void
    {
        $model = $this->context->model;

        foreach ($model->getFillable() as $field) {
            if ($this->context->isSubmitted($field)) {
                $model->$field = $this->castValue($field);
            }
        }
    }

    private function castValue(string $field): mixed
    {
        $value = $this->context->input($field);

        if ($this->context->fieldType($field) === 'date') {
            return $value ? Carbon::parse($value)->format($this->resolveDateFormat($field)) : null;
        }

        return $value;
    }

    private function resolveDateFormat(string $field): string
    {
        return data_get($this->context->fieldSpec($field), 'format', self::DEFAULT_DATE_FORMAT);
    }
}
