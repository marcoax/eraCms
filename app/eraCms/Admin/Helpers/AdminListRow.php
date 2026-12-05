<?php

namespace App\eraCms\Admin\Helpers;

use App\eraCms\Admin\Dictionary\ListMobileRole;
use Illuminate\Support\Str;

final readonly class AdminListRow
{
    /**
     * @param  list<AdminListCell>  $cells
     * @param  ?string  $rowGroup  the Row Group value, or null when the section declares none
     * @param  bool  $opensRowGroup  whether this row is the first of its Row Group
     */
    public function __construct(
        public object $article,
        public array $cells,
        public ?string $rowGroup,
        public bool $opensRowGroup,
    ) {}

    public function recordLabel(): string
    {
        $title = array_find($this->cells, fn (AdminListCell $cell): bool => $cell->mobile === ListMobileRole::TITLE && trim(strip_tags((string) $cell->text)) !== '');
        $text = $title === null ? '' : Str::squish(html_entity_decode(strip_tags((string) $title->text), ENT_QUOTES | ENT_HTML5));

        return $text !== '' ? $text : '#'.$this->article->id;
    }
}
