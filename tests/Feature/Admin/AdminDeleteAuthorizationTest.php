<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminDeleteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function user_cannot_delete_a_widget_restricted_to_su(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');
        $widget = Widget::factory()->create();

        $response = $this->actingAs($adminUser, 'admin')->deleteJson(route('admin.api.delete', [
            'section' => 'widgets',
            'id' => $widget->id,
        ]));

        $response->assertForbidden();
        $this->assertModelExists($widget);
    }

    #[Test]
    public function admin_cannot_delete_a_widget_restricted_to_su(): void
    {
        $adminUser = $this->createAdminUserWithRole('admin');
        $widget = Widget::factory()->create();

        $response = $this->actingAs($adminUser, 'admin')->deleteJson(route('admin.api.delete', [
            'section' => 'widgets',
            'id' => $widget->id,
        ]));

        $response->assertForbidden();
        $this->assertModelExists($widget);
    }

    #[Test]
    public function su_can_delete_a_widget(): void
    {
        $adminUser = $this->createAdminUserWithRole('su');
        $widget = Widget::factory()->create();

        $response = $this->actingAs($adminUser, 'admin')->deleteJson(route('admin.api.delete', [
            'section' => 'widgets',
            'id' => $widget->id,
        ]));

        $response->assertOk();
        $this->assertModelMissing($widget);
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
