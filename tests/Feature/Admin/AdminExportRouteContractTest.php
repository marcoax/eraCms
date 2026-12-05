<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminExportRouteContractTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A URL that matches no route falls through to the site-wide
     * `Route::fallback()` in routes/web.php, which redirects to the localised
     * homepage. No web URL in this application produces a 404.
     *
     * @return array<string, array{string}>
     */
    public static function unroutableUrlProvider(): array
    {
        return [
            'format outside the dictionary' => ['/exportlist/articles/pdf'],
            'legacy xls format' => ['/exportlist/articles/xls'],
            'missing format' => ['/exportlist/articles'],
            'legacy sub segment' => ['/exportlist/articles/csv/extra'],
        ];
    }

    #[Test]
    #[DataProvider('unroutableUrlProvider')]
    public function an_unroutable_export_url_never_reaches_the_controller(string $path): void
    {
        $response = $this->actingAs($this->authorizedAdminUser(), 'admin')
            ->get(admin_resolve_path().$path);

        $response->assertRedirect(url_locale('/'));
        $this->assertNull($response->headers->get('Content-Disposition'));
    }

    #[Test]
    public function an_unknown_section_does_not_produce_a_server_error(): void
    {
        $response = $this->actingAs($this->authorizedAdminUser(), 'admin')
            ->get(admin_resolve_path().'/exportlist/unicorns/csv');

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function the_route_name_still_generates_a_url(): void
    {
        $url = route('admin_exportlist', ['section' => 'articles', 'format' => 'csv']);

        $this->assertStringEndsWith('/exportlist/articles/csv', $url);
    }

    private function authorizedAdminUser(): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));

        return $adminUser;
    }
}
