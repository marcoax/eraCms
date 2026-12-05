<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Helpers\AdminModalDataMapper;
use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The navbar "Profile" link opens the admin user's own record in the quick edit
 * modal of the administrators section, whatever their role.
 */
class AdminProfileQuickEditTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_user_role_reads_their_own_record_through_quick_edit(): void
    {
        $adminUser = $this->adminWithRole('user');

        $this->actingAs($adminUser, 'admin')
            ->getJson($this->editUrl($adminUser))
            ->assertOk()
            ->assertJsonPath('data.email', $adminUser->email);
    }

    /**
     * The modal sends back the record it loaded, its role ids included, with the edits.
     */
    #[Test]
    public function a_user_role_saves_their_own_record_through_quick_edit(): void
    {
        $adminUser = $this->adminWithRole('user');
        $roleIds = $adminUser->roles()->pluck('id')->all();
        $this->actingAs($adminUser, 'admin');
        $loaded = $this->getJson($this->editUrl($adminUser))->json('data');

        $this->postJson($this->updateUrl($adminUser), array_merge($loaded, [
            'first_name' => 'Rinominato',
            'password' => 'Changed@Password1',
            'password_confirmation' => 'Changed@Password1',
        ]))->assertOk();

        $adminUser->refresh();
        $this->assertSame('Rinominato', $adminUser->first_name);
        $this->assertTrue(Hash::check('Changed@Password1', $adminUser->password));
        $this->assertSame($roleIds, $adminUser->roles()->pluck('id')->all());
    }

    #[Test]
    public function a_user_role_cannot_grant_themselves_a_role_through_quick_edit(): void
    {
        $adminUser = $this->adminWithRole('user');
        $roleIds = $adminUser->roles()->pluck('id')->all();
        $adminRole = Role::query()->firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin', 'level' => 1]);

        $this->actingAs($adminUser, 'admin')
            ->postJson($this->updateUrl($adminUser), [
                'first_name' => $adminUser->first_name,
                'last_name' => $adminUser->last_name,
                'email' => $adminUser->email,
                'locale' => $adminUser->locale,
                'role' => [$adminRole->id],
            ])
            ->assertOk();

        $this->assertSame($roleIds, $adminUser->roles()->pluck('id')->all());
    }

    #[Test]
    public function a_user_role_is_refused_another_admin_user_through_quick_edit(): void
    {
        $adminUser = $this->adminWithRole('user');
        $other = $this->adminWithRole('user');
        $firstName = $other->first_name;

        $this->actingAs($adminUser, 'admin')
            ->getJson($this->editUrl($other))
            ->assertForbidden();

        $this->actingAs($adminUser, 'admin')
            ->postJson($this->updateUrl($other), [
                'first_name' => 'Rinominato',
                'last_name' => $other->last_name,
                'email' => $other->email,
                'locale' => $other->locale,
            ])
            ->assertForbidden();

        $this->assertSame($firstName, $other->fresh()->first_name);
    }

    #[Test]
    public function the_role_field_is_hidden_from_a_user_role_only(): void
    {
        $this->actingAs($this->adminWithRole('user'), 'admin');
        $this->assertTrue((new AdminModalDataMapper(new AdminUser))->mapper()['role']['hidden']);

        $this->actingAs($this->adminWithRole('admin'), 'admin');
        $this->assertFalse((new AdminModalDataMapper(new AdminUser))->mapper()['role']['hidden']);
    }

    #[Test]
    public function every_admin_page_mounts_the_profile_modal_on_the_own_record(): void
    {
        $adminUser = $this->adminWithRole('user');

        $this->actingAs($adminUser, 'admin')
            ->get(route('admin_dashboard'))
            ->assertOk()
            ->assertSee('name="profile"', false)
            ->assertSee('modal="profile"', false)
            ->assertSee('item-id="'.$adminUser->id.'"', false)
            ->assertSee('href="'.url(admin_resolve_route('/edit/adminusers/'.$adminUser->id)).'"', false);
    }

    #[Test]
    public function the_own_profile_edit_page_stays_reachable(): void
    {
        $adminUser = $this->adminWithRole('user');

        $this->actingAs($adminUser, 'admin')
            ->get(url(admin_resolve_route('/edit/adminusers/'.$adminUser->id)))
            ->assertOk();
    }

    private function editUrl(AdminUser $adminUser): string
    {
        return url(admin_resolve_path()."/api/edit/AdminUser/{$adminUser->id}?section=adminusers");
    }

    private function updateUrl(AdminUser $adminUser): string
    {
        return route('admin.crud.update', ['section' => 'adminusers', 'model' => 'AdminUser', 'id' => $adminUser->id]);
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
