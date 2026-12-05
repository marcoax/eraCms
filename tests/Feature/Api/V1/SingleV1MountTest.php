<?php

namespace Tests\Feature\Api\V1;

use App\eraCms\Api\User\V1\NewsController;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SingleV1MountTest extends TestCase
{
    #[Test]
    public function the_v1_api_is_mounted_only_under_the_api_prefix(): void
    {
        $strayMounts = $this->v1Routes()
            ->reject(fn (RegisteredRoute $route) => str_starts_with($route->uri(), 'api/v1/'))
            ->map(fn (RegisteredRoute $route) => $route->uri())
            ->unique()
            ->values();

        $this->assertSame(
            [],
            $strayMounts->all(),
            'The V1 controllers must be mounted once, from routes/api.php.'
        );
    }

    #[Test]
    public function every_v1_route_negotiates_the_locale_from_the_request_header(): void
    {
        $v1Routes = $this->v1Routes();

        $this->assertNotEmpty($v1Routes, 'Expected the V1 API to be mounted under api/v1/.');

        $withoutLocaleNegotiation = $v1Routes
            ->reject(fn (RegisteredRoute $route) => in_array('localone', $route->gatherMiddleware(), true))
            ->map(fn (RegisteredRoute $route) => $route->uri())
            ->unique()
            ->values();

        $this->assertSame(
            [],
            $withoutLocaleNegotiation->all(),
            'V1 resolves the locale from Accept-Language, never from the URL.'
        );
    }

    #[Test]
    public function user_v1_route_selection_detects_stray_mounts_without_including_admin_routes(): void
    {
        $stray = Route::get('en/v1/news', [NewsController::class, 'index']);
        $admin = Route::getRoutes()->getByName('admin-api.sections.index');

        $this->assertNotNull($admin);
        $this->assertContains($stray, $this->v1Routes());
        $this->assertNotContains($admin, $this->v1Routes());
    }

    /**
     * Every versioned User V1 controller route, including mounts outside api/v1/.
     *
     * @return Collection<int, RegisteredRoute>
     */
    private function v1Routes(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RegisteredRoute $route) => preg_match('#(^|/)v1(/|$)#', $route->uri()) === 1)
            ->filter(fn (RegisteredRoute $route) => str_starts_with($route->getActionName(), 'App\\eraCms\\Api\\User\\V1\\'))
            ->values();
    }
}
