<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminModelActionTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminConfigList = $this->getAdminEnvironmentSetUp();
        $this->adminOption = $this->getAdminOptionSetUp();

        $this->adminUser = AdminUser::factory()->create();
        $role_admin = Role::factory()->create(['name' => 'admin', 'level' => 10]);
        $this->adminUser->roles()->attach($role_admin);
    }

    /** Rendering coverage for configured section keys; authorization is tested with middleware elsewhere. */
    #[Test]
    public function all_the_sections_in_the_admin_list_can_be_generated(): void
    {
        $this->actingAs($this->adminUser, 'admin');

        $sections = [];
        foreach ($this->adminConfigList as $section => $item) {
            if (data_get($item, 'model')) {
                $sections[] = $section;
                $this->get(route('admin_create', ['section' => $section]))->assertOk();
            }
        }
        $this->assertContains('courses', $sections);

    }
}
