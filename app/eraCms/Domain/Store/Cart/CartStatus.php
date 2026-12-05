<?php

namespace App\eraCms\Domain\Store\Cart;

enum CartStatus: int
{
    case New = 0;
    case Sent = 1;
    case Disabled = 2;
}
