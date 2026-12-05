<?php

namespace Tests\Feature\Doctor;

use App\Doctor\Diagnostics\RouteListIsAvailable;
use Illuminate\Support\Facades\Process;
use Laravel\Doctor\Facades\Doctor;
use Laravel\Doctor\Results\Status;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RouteListIsAvailableTest extends TestCase
{
    #[Test]
    public function it_passes_when_the_route_list_command_returns_routes(): void
    {
        $this->fakeRouteList(json_encode([
            ['method' => 'GET', 'uri' => 'api/v1/news', 'name' => 'api.v1.news.index'],
        ]));

        $result = (new RouteListIsAvailable)->check();

        $this->assertSame(Status::Pass, $result->status);
        $this->assertSame('route-list-is-available.available', $result->code);
    }

    #[Test]
    public function it_fails_with_the_command_output_when_the_route_list_command_errors(): void
    {
        $this->fakeRouteList('The "locale" argument does not exist.', exitCode: 1);

        $result = (new RouteListIsAvailable)->check();

        $this->assertSame(Status::Fail, $result->status);
        $this->assertSame('route-list-is-available.command-failed', $result->code);
        $this->assertSame('The "locale" argument does not exist.', $result->details);
    }

    #[Test]
    public function it_fails_when_the_command_succeeds_without_returning_a_route_list(): void
    {
        $this->fakeRouteList("Your application doesn't have any routes.");

        $result = (new RouteListIsAvailable)->check();

        $this->assertSame(Status::Fail, $result->status);
        $this->assertSame('route-list-is-available.unexpected-output', $result->code);
    }

    #[Test]
    public function it_is_registered_with_doctor(): void
    {
        $this->fakeRouteList(json_encode([['method' => 'GET', 'uri' => '/']]));

        $report = Doctor::only(RouteListIsAvailable::class)->run();

        $this->assertCount(1, $report->diagnostics());
        $this->assertFalse($report->hasFailures());
    }

    /**
     * Fake the route list command with the given output and exit code.
     */
    private function fakeRouteList(string $output, int $exitCode = 0): void
    {
        Process::fake([
            '*route:list*' => Process::result(output: $output, exitCode: $exitCode),
        ]);

        Process::preventStrayProcesses();
    }
}
