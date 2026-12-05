<?php

namespace Tests\Feature\Admin;

use App\eraCms\Tools\ErrorCodes;
use App\Models\AdminUser;
use App\Models\Role;
use App\Models\Social;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The quick-edit modal loads and saves a record by id: a record that no longer exists
 * answers 404 in the admin API contract, after the section and its roles are checked.
 */
class AdminCrudMissingRecordTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_missing_record_cannot_be_loaded(): void
    {
        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->getJson($this->crudUrl('edit', 999))
            ->assertNotFound()
            ->assertJson(['status' => 'KO', 'error_code' => ErrorCodes::DataNotFound]);
    }

    #[Test]
    public function a_missing_record_cannot_be_saved_and_nothing_is_written(): void
    {
        $social = Social::factory()->create(['title' => 'Before']);

        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->postJson($this->crudUrl('update', 999), $this->payload())
            ->assertNotFound()
            ->assertJson(['status' => 'KO', 'error_code' => ErrorCodes::DataNotFound]);

        $this->assertSame(1, Social::count());
        $this->assertSame('Before', $social->fresh()->title);
    }

    #[Test]
    public function an_existing_record_is_loaded_and_saved(): void
    {
        $social = Social::factory()->create(['title' => 'Before']);
        $admin = $this->adminWithRole('su');

        $this->actingAs($admin, 'admin')
            ->getJson($this->crudUrl('edit', $social->id))
            ->assertOk()
            ->assertJsonPath('data.id', $social->id);

        $this->actingAs($admin, 'admin')
            ->postJson($this->crudUrl('update', $social->id), $this->payload())
            ->assertOk();

        $this->assertSame('Saved', $social->fresh()->title);
    }

    #[Test]
    public function loading_an_existing_record_after_a_missing_one_clears_the_error(): void
    {
        $social = Social::factory()->create();
        $this->actingAs($this->adminWithRole('su'), 'admin');

        $this->getJson($this->crudUrl('edit', 999))->assertNotFound()
            ->assertJson(['status' => 'KO', 'error_code' => ErrorCodes::DataNotFound]);

        $this->getJson($this->crudUrl('edit', $social->id))->assertOk()
            ->assertJson(['status' => 'OK', 'error_code' => '', 'error' => '', 'msg' => '', 'message' => ''])
            ->assertJsonPath('data.id', $social->id);
    }

    #[Test]
    public function the_section_and_its_roles_are_checked_before_the_record(): void
    {
        config()->set('eraCms.admin.list.section.socials.roles', ['su']);

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->getJson($this->crudUrl('edit', 999))
            ->assertForbidden();

        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->postJson($this->crudUrl('update', 999, 'unknown_section'), $this->payload())
            ->assertNotFound()
            ->assertJsonMissing(['error_code' => ErrorCodes::DataNotFound]);
    }

    private function crudUrl(string $action, int $id, string $section = 'socials'): string
    {
        return url(admin_resolve_path()."/api/{$action}/Social/{$id}").'?section='.$section;
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(
            Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10])
        );

        return $adminUser;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return ['title' => 'Saved', 'icon' => 'facebook', 'link' => 'https://example.test/facebook', 'sort' => 1];
    }
}
