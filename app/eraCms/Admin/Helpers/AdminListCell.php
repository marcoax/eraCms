<?php

namespace App\eraCms\Admin\Helpers;

use App\eraCms\Admin\Dictionary\ListMobileRole;

final readonly class AdminListCell
{
    /**
     * @param  array{column: string, kind: 'standard', value: bool|string|list<?string>|null, options: list<array{value: string, label: string}>, url: ?string, thumbnail: ?string, edit: ?array{url: string, method: string, field: string}}|array{column: string, kind: 'blade', html: string}  $data  the cell as the list response carries it
     * @param  ?string  $text  what the cell reads as, markup included; it names the record when the cell is the mobile title
     * @param  ListMobileRole  $mobile  where the cell appears in the mobile card
     */
    public function __construct(
        public array $data,
        public ?string $text,
        public ListMobileRole $mobile = ListMobileRole::HIDDEN,
    ) {}
}
