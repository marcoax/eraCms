<?php

namespace App\eraCms\Optionable;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Listable
{
    public string $sort;

    /**
     * @param  string  $label  column shown to the user
     * @param  string  $key  column submitted as the option value
     * @param  string|null  $sort  column the options are ordered by, defaults to the label
     * @param  string|null  $active  activation flag column, null lists inactive records too
     * @param  list<string>  $filters  columns the list endpoint may filter by
     */
    public function __construct(
        public string $label,
        public string $key = 'id',
        ?string $sort = null,
        public ?string $active = 'is_active',
        public array $filters = [],
    ) {
        $this->sort = $sort ?? $label;
    }
}
