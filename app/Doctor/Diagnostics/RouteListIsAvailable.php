<?php

namespace App\Doctor\Diagnostics;

use Illuminate\Support\Facades\Process;
use Laravel\Doctor\Diagnostic;
use Laravel\Doctor\Results\DiagnosticResult;
use Laravel\Doctor\Results\Message;
use Laravel\Doctor\Support\Details;

class RouteListIsAvailable extends Diagnostic
{
    public string $name = 'Route list is available';

    public string $group = 'routing';

    /**
     * Get the diagnostic's named message definitions.
     *
     * @return array<string, string|Message>
     */
    protected function messages(): array
    {
        return [
            'available' => 'The route list command returns the registered routes.',
            'command-failed' => Message::make(
                summary: 'The route list command could not be run.',
                remediation: 'Run `php artisan route:list --json` and resolve the reported error. A package command that extends Laravel\'s `route:list`, such as `route:trans:list` from mcamara/laravel-localization, can inherit its signature and break the core command.',
            ),
            'unexpected-output' => Message::make(
                summary: 'The route list command did not return a route list.',
                remediation: 'Run `php artisan route:list --json` and inspect what the command printed instead of a JSON array of routes.',
            ),
        ];
    }

    /**
     * Run the diagnostic.
     */
    public function check(): DiagnosticResult
    {
        $process = Process::path(base_path())->timeout(30)->run([
            PHP_BINARY,
            'artisan',
            'route:list',
            '--json',
            '--no-interaction',
        ]);

        if (! $process->successful()) {
            return $this->fail('command-failed')->withDetails(Details::processOutput(
                $process->output(),
                $process->errorOutput(),
                sprintf('The command exited with status %d without output.', $process->exitCode() ?? -1),
            ));
        }

        $routes = json_decode($process->output(), true);

        if (! is_array($routes) || $routes === []) {
            return $this->fail('unexpected-output')->withDetails(Details::processOutput(
                $process->output(),
                $process->errorOutput(),
                'The command exited successfully without output.',
            ));
        }

        return $this->pass('available');
    }
}
