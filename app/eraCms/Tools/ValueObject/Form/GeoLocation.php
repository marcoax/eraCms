<?php

namespace App\eraCms\Tools\ValueObject\Form;

class GeoLocation extends DataFormObject
{
    public string $type = 'component';

    public bool $required = true;

    public int $hidden = 0;

    public string $label = 'lng';

    public string $extramsg = '';

    public int $display = 1;

    public array $validation = [
        'lng' => ['required'],
        'lat' => ['required'],
    ];

    public function __construct(...$parameters)
    {
        $this->setOptions($parameters);
    }
}
