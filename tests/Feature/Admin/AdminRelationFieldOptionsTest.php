<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A multiple relation saves only the options its form renders: the administrators'
 * `role` field hides `su` from anyone but a super user, so an admin cannot submit it.
 */
class AdminRelationFieldOptionsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_admin_cannot_give_themselves_the_super_user_role(): void
    {
        $admin = $this->adminWithRole('admin');

        $this->actingAs($admin, 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $admin->id]), $this->payloadFor($admin, ['su']))
            ->assertSessionHasErrors('role');

        $this->assertSame(['admin'], $admin->roles()->pluck('name')->all());
    }

    #[Test]
    public function the_quick_edit_rejects_the_super_user_role_from_an_admin(): void
    {
        $target = $this->adminWithRole('user');

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->postJson(route('admin.crud.update', ['model' => 'AdminUser', 'id' => $target->id, 'section' => 'adminusers']), $this->payloadFor($target, ['su']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame(['user'], $target->roles()->pluck('name')->all());
    }

    #[Test]
    public function an_admin_gives_the_roles_the_form_offers(): void
    {
        $target = $this->adminWithRole('user');

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $target->id]), $this->payloadFor($target, ['admin']))
            ->assertSessionHasNoErrors();

        $this->assertSame(['admin'], $target->roles()->pluck('name')->all());
    }

    #[Test]
    public function a_super_user_gives_the_super_user_role(): void
    {
        $target = $this->adminWithRole('admin');

        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->post(route('admin_update', ['section' => 'adminusers', 'id' => $target->id]), $this->payloadFor($target, ['su']))
            ->assertSessionHasNoErrors();

        $this->assertSame(['su'], $target->roles()->pluck('name')->all());
    }

    /**
     * @param  array<int, string>  $roles
     * @return array<string, mixed>
     */
    private function payloadFor(AdminUser $adminUser, array $roles): array
    {
        return [
            'first_name' => $adminUser->first_name,
            'last_name' => $adminUser->last_name,
            'email' => $adminUser->email,
            'locale' => $adminUser->locale,
            'role' => array_map(fn (string $name): int => $this->role($name)->id, $roles),
        ];
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach($this->role($role));

        return $adminUser;
    }

    private function role(string $name): Role
    {
        return Role::query()->firstOrCreate(['name' => $name], ['display_name' => ucfirst($name), 'level' => 1]);
    }
}
