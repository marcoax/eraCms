<?php

namespace App\eraCms\Domain\Store\Support;

class TaxHelper
{
    public static function getVat($amount, $vat_percent): float|int
    {
        return ($amount * $vat_percent) / 100;
    }

    public static function unboundTax($amount, $vat_percent): float|int
    {
        return (100 * $amount) / (100 + $vat_percent);
    }

    public static function extractTax($amount, $vat_percent)
    {
        return number_format($amount - self::unboundTax($amount, $vat_percent), 2);
    }
}
