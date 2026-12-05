<?php

namespace App\eraCms\Domain\Newsletter\Contract;

use Illuminate\Http\Request;

interface SubscribesNewsletter
{
    public function execute(Request $attributes);
}
