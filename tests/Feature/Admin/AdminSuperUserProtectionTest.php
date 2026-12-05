<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A super user is only reachable by another super user, on every route of the
 * administrators section — the reads the interface offers as much as the writes
 * it does not.
 */
class AdminSuperUserProtectionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_admin_role_cannot_delete_a_super_user(): void
    {
        $adminUser = $this->adminWithRole('admin');
        $superUser = $this->adminWithRole('su');

        $response = $this->actingAs($adminUser, 'admin')
            ->deleteJson(route('admin.api.delete', ['section' => 'adminusers', 'id' => $superUser->id]));

        $response->assertForbidden();
        $this->assertModelExists($superUser);
    }

    #[Test]
    public function an_admin_role_cannot_update_a_super_user(): void
    {
        $adminUser = $this->adminWithRole('admin');
        $superUser = $this->adminWithRole('su');
        $attributes = $superUser->only(['first_name', 'last_name', 'email', 'locale', 'password']);
        $roleIds = $superUser->roles()->pluck('id')->all();

        $response = $this->actingAs($adminUser, 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $superUser->id]),
                $this->payloadFor($superUser));

        $response->assertRedirect(admin_resolve_path());
        $this->assertSame($attributes, $superUser->fresh()->only(array_keys($attributes)));
        $this->assertSame($roleIds, $superUser->roles()->pluck('id')->all());
    }

    #[Test]
    public function an_admin_role_still_updates_their_own_record(): void
    {
        $adminUser = $this->adminWithRole('admin');

        $response = $this->actingAs($adminUser, 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $adminUser->id]),
                $this->payloadFor($adminUser));

        $response->assertRedirect(ma_get_admin_edit_url($adminUser));
        $this->assertSame('Rinominato', $adminUser->fresh()->first_name);
    }

    #[Test]
    public function a_user_role_still_updates_their_own_record(): void
    {
        $adminUser = $this->adminWithRole('user');

        $this->actingAs($adminUser, 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $adminUser->id]),
                $this->payloadFor($adminUser));

        $this->assertSame('Rinominato', $adminUser->fresh()->first_name);
    }

    #[Test]
    public function a_super_user_updates_another_super_user(): void
    {
        $actor = $this->adminWithRole('su');
        $target = $this->adminWithRole('su');

        $this->actingAs($actor, 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $target->id]),
                $this->payloadFor($target));

        $this->assertSame('Rinominato', $target->fresh()->first_name);
    }

    #[Test]
    public function a_super_user_deletes_another_super_user(): void
    {
        $actor = $this->adminWithRole('su');
        $target = $this->adminWithRole('su');

        $this->actingAs($actor, 'admin')
            ->deleteJson(route('admin.api.delete', ['section' => 'adminusers', 'id' => $target->id]));

        $this->assertModelMissing($target);
    }

    /**
     * The section declares no export today: the coverage is here so that turning
     * the action on cannot reopen the hole from the export side.
     */
    #[Test]
    public function the_admin_user_export_hides_super_users_from_an_admin_role(): void
    {
        Config::set('eraCms.admin.list.section.adminusers.actions.export', 1);
        Config::set('eraCms.admin.list.section.adminusers.field_exportable', [
            'email' => ['type' => 'text', 'label' => 'Email', 'field' => 'email'],
        ]);

        $adminUser = $this->adminWithRole('admin');
        $superUser = $this->adminWithRole('su');

        $csv = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_exportlist', ['section' => 'adminusers', 'format' => 'csv']))
            ->baseResponse->getFile()->getContent();

        $this->assertStringContainsString($adminUser->email, $csv);
        $this->assertStringNotContainsString($superUser->email, $csv);
    }

    /**
     * The whole form the administrators section validates, renaming the record.
     *
     * @return array<string, mixed>
     */
    private function payloadFor(AdminUser $adminUser): array
    {
        return [
            'first_name' => 'Rinominato',
            'last_name' => $adminUser->last_name,
            'email' => $adminUser->email,
            'locale' => $adminUser->locale,
            'role' => $adminUser->roles()->pluck('id')->all(),
        ];
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(
            Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 1])
        );

        return $adminUser;
    }
}
