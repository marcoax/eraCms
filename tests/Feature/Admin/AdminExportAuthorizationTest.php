<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class AdminExportAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function formatProvider(): array
    {
        return [
            'csv' => ['csv'],
            'xlsx' => ['xlsx'],
        ];
    }

    #[Test]
    #[DataProvider('formatProvider')]
    public function guest_cannot_export(string $format): void
    {
        $response = $this->get($this->exportUrl('articles', $format));

        $response->assertRedirect(route('admin_login'));
        $response->assertHeaderMissing('Content-Disposition');
        $this->assertStringNotContainsString('text/csv', $response->headers->get('Content-Type', ''));
        $this->assertStringNotContainsString('spreadsheetml', $response->headers->get('Content-Type', ''));
        $this->assertNotInstanceOf(BinaryFileResponse::class, $response->baseResponse);
    }

    #[Test]
    #[DataProvider('formatProvider')]
    public function user_without_the_section_role_cannot_export(string $format): void
    {
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')->get($this->exportUrl('provinces', $format));

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    #[DataProvider('formatProvider')]
    public function user_with_the_section_role_but_a_disabled_export_action_cannot_export(string $format): void
    {
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')->get($this->exportUrl('locations', $format));

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    #[DataProvider('formatProvider')]
    public function malformed_exportable_field_configuration_cannot_export(string $format): void
    {
        config()->set('eraCms.admin.list.section.articles.field_exportable', 'invalid');
        $adminUser = $this->createAdminUserWithRole('admin');

        $response = $this->actingAs($adminUser, 'admin')->get($this->exportUrl('articles', $format));

        $response->assertRedirect(admin_resolve_path());
    }

    private function exportUrl(string $section, string $format): string
    {
        return route('admin_exportlist', ['section' => $section, 'format' => $format]);
    }

    private function createAdminUserWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create([
            'name' => $role,
            'level' => 1,
        ]));

        return $adminUser;
    }
}
