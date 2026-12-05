<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Both APIs switched off: the User API by its Capability, the Admin API in
 * config/eraCms/api/routes.php. The switches are read while the
 * routes load, so the application is booted with them already off.
 */
class ApiRoutesToggleTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = require __DIR__.'/../../../bootstrap/app.php';

        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $app['config']->set('eraCms.capabilities.user-api', false);
            $app['config']->set('eraCms.api.routes.admin.enabled', false);
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    #[Test]
    public function a_switched_off_user_api_answers_404_as_json_api(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/v1/news');

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertExactJson([
            'errors' => [
                ['status' => '404', 'title' => 'Not Found', 'detail' => 'The requested resource does not exist.'],
            ],
        ]);
    }

    /**
     * Auth and user keep the legacy error shape only while the User API is on.
     */
    #[Test]
    #[DataProvider('switchedOffUserApiRequests')]
    public function a_switched_off_user_api_answers_its_rpc_paths_and_write_methods_404_as_json_api(string $method, string $uri): void
    {
        $response = $this->json($method, $uri);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '404');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function switchedOffUserApiRequests(): array
    {
        return [
            'auth read' => ['GET', '/api/v1/auth/login'],
            'user read' => ['GET', '/api/v1/user'],
            'auth write' => ['POST', '/api/v1/auth/login'],
        ];
    }

    #[Test]
    public function a_switched_off_admin_api_answers_write_methods_404_as_json_api(): void
    {
        $response = $this->postJson('/api/admin/v1/sections');

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    #[TestWith(['/api/admin/v1/openapi.json'])]
    #[TestWith(['/api/admin/v1/postman.json'])]
    public function a_switched_off_admin_api_answers_its_documentation_404_as_json_api(string $uri): void
    {
        $this->assertFalse(Route::has('admin-api.openapi') || Route::has('admin-api.postman'));

        $this->getJson($uri)->assertNotFound()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    public function a_switched_off_admin_api_keeps_the_admin_session_api_registered(): void
    {
        $this->assertTrue(Route::has('admin.api.dashboard'));
    }
}
