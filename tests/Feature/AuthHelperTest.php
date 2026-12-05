<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthHelperTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_have_no_authenticated_user_or_admin_roles(): void
    {
        $this->assertNull(auth_user());
        $this->assertNull(auth_user('admin'));
        $this->assertFalse(isSu());
        $this->assertFalse(cmsUserHasRole('su'));
        $this->assertFalse(cmsUserHasRole([]));
    }

    #[Test]
    public function it_resolves_users_from_the_requested_guard(): void
    {
        $user = User::factory()->create();
        $admin = AdminUser::factory()->create();

        $this->actingAs($user);
        auth('admin')->setUser($admin);

        $this->assertTrue(auth_user()->is($user));
        $this->assertTrue(auth_user('admin')->is($admin));
    }

    #[Test]
    public function it_checks_single_and_multiple_admin_roles(): void
    {
        $admin = $this->adminWithRole('editor');
        $this->actingAs($admin, 'admin');

        $this->assertTrue(cmsUserHasRole('editor'));
        $this->assertTrue(cmsUserHasRole(['su', 'editor']));
        $this->assertFalse(cmsUserHasRole(['su', 'admin']));
        $this->assertFalse(isSu());
    }

    #[Test]
    public function it_identifies_a_superuser(): void
    {
        $admin = $this->adminWithRole('su');
        $this->actingAs($admin, 'admin');

        $this->assertTrue(isSu());
    }

    #[Test]
    public function it_compares_owner_ids_without_numeric_type_juggling(): void
    {
        $admin = $this->adminWithRole('editor');
        $this->actingAs($admin, 'admin');

        $this->assertTrue(cmsUserIsOwner((string) $admin->id, $admin->id));
        $this->assertFalse(cmsUserIsOwner($admin->id + 1, $admin->id));
        $this->assertFalse(cmsUserIsOwner('0'.$admin->id, $admin->id));
        $this->assertFalse(cmsUserIsOwner($admin->id.'e0', $admin->id));
        $this->assertFalse(cmsUserIsOwner(null, $admin->id));
    }

    #[Test]
    public function ownership_is_the_id_comparison_whatever_the_role(): void
    {
        foreach (['su', 'admin'] as $roleName) {
            $admin = $this->adminWithRole($roleName);
            $this->actingAs($admin, 'admin');

            $this->assertTrue(cmsUserIsOwner($admin->id, $admin->id));
            $this->assertFalse(cmsUserIsOwner(999, $admin->id));
        }
    }

    #[Test]
    public function it_validates_optional_single_and_multiple_role_restrictions(): void
    {
        $admin = $this->adminWithRole('editor');
        $this->actingAs($admin, 'admin');

        $this->assertTrue(cmsUserValidateRoles([]));
        $this->assertTrue(cmsUserValidateRoles(['roles' => false]));
        $this->assertTrue(cmsUserValidateRoles(['roles' => 'editor']));
        $this->assertTrue(cmsUserValidateRoles(['roles' => ['su', 'editor']]));
        $this->assertFalse(cmsUserValidateRoles(['roles' => 'admin']));
        $this->assertFalse(cmsUserValidateRoles(['roles' => 1]));
        $this->assertFalse(cmsUserValidateRoles(['roles' => new \stdClass]));
    }

    #[Test]
    public function it_filters_disabled_denied_and_malformed_actions(): void
    {
        $admin = $this->adminWithRole('editor');
        $this->actingAs($admin, 'admin');

        $actions = cmsUserValidateActionRoles([
            'open' => 1,
            'disabled' => 0,
            'allowed' => ['roles' => ['editor']],
            'denied' => ['roles' => ['admin']],
            'malformed-number' => ['roles' => 1],
            'malformed-object' => ['roles' => new \stdClass],
        ]);

        $this->assertSame(['open', 'allowed'], $actions->keys()->all());
    }

    private function adminWithRole(string $roleName): AdminUser
    {
        $admin = AdminUser::factory()->create();
        $role = Role::factory()->create([
            'name' => $roleName,
            'display_name' => ucfirst($roleName),
            'level' => 1,
        ]);
        $admin->roles()->attach($role);

        return $admin;
    }
}
