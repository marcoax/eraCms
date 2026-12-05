<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

/**
 * The admin map picker: stores the chosen position in the model's `lat` and `lng` columns,
 * or in the columns named by `latField` and `lngField`.
 */
final class GeoMap extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $extraMsg;

    public int $display;

    public string $cssClassElement;

    public array $validation;

    public array $config;

    public function __construct(

        bool $required = false,
        int $hidden = 0,
        string $label = 'Posizione',
        string $extraMsg = '',
        int $display = 1,
        string $cssClassElement = 'col-span-12 sm:col-span-10',
        ?array $validation = null,
        string $latField = 'lat',
        string $lngField = 'lng',
    ) {

        $this->type = FormInputType::value(FormInputType::COMPONENT);
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label;
        $this->extraMsg = $extraMsg;
        $this->display = $display;
        $this->cssClassElement = $cssClassElement;
        $this->validation = $validation ?? [
            $latField => ['nullable', 'numeric', 'between:-90,90'],
            $lngField => ['nullable', 'numeric', 'between:-180,180'],
        ];
        $this->config = ['latField' => $latField, 'lngField' => $lngField];
    }
}
