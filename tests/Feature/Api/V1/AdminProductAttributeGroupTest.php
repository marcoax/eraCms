<?php

namespace Tests\Feature\Api\V1;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminProductAttributeGroupTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // SetLocaleAdmin applies the admin locale to the request, and the
        // translated attribute names are resolved against it.
        $this->adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $role_admin = Role::factory()->create(['name' => 'admin', 'level' => 10]);
        $this->adminUser->roles()->attach($role_admin);
    }

    #[Test]
    public function an_empty_attribute_group_list_is_returned_as_an_empty_collection(): void
    {
        $response = $this->actingAs($this->adminUser, 'admin')->get(route('admin.attributegroup.index'));

        $response->assertStatus(200);
        $response->assertExactJson(['data' => []]);
    }

    #[Test]
    public function the_attribute_groups_are_returned_ordered_by_sort(): void
    {
        $this->createAttributeGroupType();
        $second = $this->createAttributeGroup(['en' => 'second group', 'it' => 'secondo gruppo'], 20);
        $first = $this->createAttributeGroup(['en' => 'first group', 'it' => 'primo gruppo'], 10);

        $response = $this->actingAs($this->adminUser, 'admin')->get(route('admin.attributegroup.index'));

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.id', $first->id);
        $response->assertJsonPath('data.1.id', $second->id);
    }
}
