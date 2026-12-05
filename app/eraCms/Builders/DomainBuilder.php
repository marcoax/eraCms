<?php

namespace App\eraCms\Builders;

class DomainBuilder extends EraCmsBuilder
{
    public function byDomain($domain)
    {
        return $this->where('domain', $domain)->published();
    }
}
