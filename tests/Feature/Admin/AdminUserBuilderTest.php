<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUserBuilderTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_leaves_super_users_out_of_the_query(): void
    {
        $superUser = $this->adminWithRole('su');
        $adminUser = $this->adminWithRole('admin');
        $withoutRoles = AdminUser::factory()->create(['locale' => 'en']);

        $ids = AdminUser::query()->withoutSuperUsers()->pluck('id');

        $this->assertTrue($ids->contains($adminUser->id));
        $this->assertTrue($ids->contains($withoutRoles->id));
        $this->assertFalse($ids->contains($superUser->id));
    }

    #[Test]
    public function it_leaves_out_an_admin_user_who_is_also_a_super_user(): void
    {
        $adminUser = $this->adminWithRole('admin');
        $adminUser->roles()->attach(
            Role::query()->firstOrCreate(['name' => 'su'], ['display_name' => 'Su', 'level' => 1])
        );

        $this->assertFalse(
            AdminUser::query()->withoutSuperUsers()->whereKey($adminUser->id)->exists()
        );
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
