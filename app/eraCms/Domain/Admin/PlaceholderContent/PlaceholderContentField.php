<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

final readonly class PlaceholderContentField
{
    public function __construct(
        public string $name,
        public bool $isLong,
        public bool $isHtml,
        public int $maxLength,
        public PlaceholderContentSize $size,
    ) {}
}
