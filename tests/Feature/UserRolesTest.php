<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_user_carries_the_roles_attached_through_the_pivot(): void
    {
        $user = User::factory()->create();

        $user->roles()->attach($this->role('customer'));

        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('reseller'));
    }

    #[Test]
    public function the_pivot_holds_a_user_apart_from_an_admin_user_with_the_same_id(): void
    {
        $user = User::factory()->create();
        $role = $this->role('customer');

        $user->roles()->attach($role);

        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
        $this->assertDatabaseMissing('adminuser_role', [
            'adminuser_id' => $user->id,
            'role_id' => $role->id,
        ]);
    }

    #[Test]
    public function deleting_a_user_takes_its_pivot_rows_with_it(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach($this->role('customer'));

        $user->delete();

        $this->assertDatabaseEmpty('role_user');
    }

    #[Test]
    public function roles_work_when_the_default_cache_store_does_not_support_tags(): void
    {
        config(['cache.default' => 'database']);

        $user = User::factory()->create();
        $user->roles()->attach($this->role('customer'));
        $user->save();

        $this->assertTrue($user->hasRole('customer'));

        $user->roles()->attach($this->role('reseller'));
        $user->save();

        $this->assertTrue($user->hasRole('reseller'));
    }

    private function role(string $name): Role
    {
        return Role::factory()->create([
            'name' => $name,
            'display_name' => ucfirst($name),
            'level' => 1,
        ]);
    }
}
