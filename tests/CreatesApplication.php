<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;

trait CreatesApplication
{
    protected ?string $websiteRequestUri = null;

    /**
     * Reboot before creating fixtures, with the URL available to localization during routing.
     * Repeat for each redirect destination; the package retains the bootstrap request.
     */
    protected function refreshApplicationForWebsiteUri(string $uri): void
    {
        $this->tearDown();
        $this->websiteRequestUri = $uri;

        try {
            $this->setUp();
        } finally {
            $this->websiteRequestUri = null;
        }
    }

    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if ($this->websiteRequestUri !== null) {
            $uri = $this->websiteRequestUri;
            $app->afterBootstrapping(SetRequestForConsole::class, function (Application $app) use ($uri): void {
                $app->instance('request', Request::create(rtrim($app['config']['app.url'], '/').'/'.ltrim($uri, '/')));
            });
        }

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
