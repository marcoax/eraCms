<?php

namespace App\Console\Commands\Support\ModuleBuilder;

use RuntimeException;

class ModuleSpecException extends RuntimeException
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(implode(PHP_EOL, $problems));
    }
}
