<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class DateObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $placeholder;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public string|float|int $default_value;

    public string $cssClassElement;

    public string $format;

    public string $cssClass;

    public array $validation;

    public array $config;

    public function __construct(

        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string|float|int $default_value = '',
        string $format = 'd-m-Y',
        string $cssClass = '',
        array $validation = [],

    ) {

        $this->type = FormInputType::DATE->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.date');
        $this->placeholder = $placeholder ?: trans('admin.label.date');
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->cssClass = $cssClass;
        $this->format = $format;
        $this->validation = $validation;
        $this->config = self::pickerConfig($format);
        $this->setValidation();
    }

    /**
     * @return array{dateFormat: string, enableTime?: true, enableSeconds?: true, noCalendar?: true}
     */
    public static function pickerConfig(string $format): array
    {
        return array_filter([
            'dateFormat' => strtr($format, ['s' => 'S']),
            'enableTime' => str_contains($format, 'H'),
            'enableSeconds' => str_contains($format, 's'),
            'noCalendar' => ! str_contains($format, 'd'),
        ]);
    }

    protected function setValidation(): void
    {
        if (empty($this->validation)) {

            $this->validation = ($this->required) ? ['required', 'date_format:d-m-Y'] : ['nullable', 'date_format:d-m-Y'];
        }

    }
}
