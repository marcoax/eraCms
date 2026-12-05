<?php

namespace Tests\Feature\Console;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\RouteListCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RouteTranslationsListCommandTest extends TestCase
{
    #[Test]
    public function the_core_route_list_command_keeps_its_own_name(): void
    {
        $command = $this->app->make(Kernel::class)->all()['route:list'];

        $this->assertSame(RouteListCommand::class, $command::class);
    }

    #[Test]
    public function the_translated_route_list_command_runs(): void
    {
        $this->artisan('route:trans:list', ['locale' => 'en'])->assertExitCode(0);
    }
}
