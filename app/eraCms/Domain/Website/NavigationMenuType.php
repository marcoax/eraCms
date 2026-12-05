<?php

namespace App\eraCms\Domain\Website;

enum NavigationMenuType: string
{
    case Default = 'default';
    case Slide = 'slide';
    case Fullscreen = 'fullscreen';

    public static function value(NavigationMenuType $type): string
    {
        return $type->value;
    }
}
