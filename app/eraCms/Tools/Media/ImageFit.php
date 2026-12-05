<?php

namespace App\eraCms\Tools\Media;

enum ImageFit: string
{
    case Cover = 'cover';
    case Best = 'best';
    case Contain = 'contain';
    case Fill = 'fill';

    public static function fromLegacy(string $value): self
    {
        return self::tryFrom($value) ?? self::Cover;
    }
}
