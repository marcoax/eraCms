<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Category;
use App\Models\Course;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseAdminTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminOption = $this->getAdminOptionSetUp();
        $this->adminUser = AdminUser::factory()->create();
        $role_admin = Role::factory()->create(['name' => 'admin', 'level' => 10]);
        $this->adminUser->roles()->attach($role_admin);
    }

    #[Test]
    public function it_can_display_courses_list(): void
    {
        $this->actingAs($this->adminUser, 'admin');

        $response = $this->get(route('admin_list', ['section' => 'courses']));

        $response->assertStatus(200);
    }

    #[Test]
    public function the_form_offers_categories_as_the_first_field_after_the_id(): void
    {
        $this->actingAs($this->adminUser, 'admin');
        $category = Category::factory()->create(['title' => 'Pottery Workshops']);
        $course = Course::factory()->create(['category_id' => $category->id]);

        $this->assertSame(['id', 'category_id'], array_slice(array_keys($course->getFieldSpec()), 0, 2));
        $this->get(route('admin_edit', ['section' => 'courses', 'id' => $course->id]))
            ->assertOk()
            ->assertSee('Pottery Workshops');
    }

    #[Test]
    public function it_can_store_a_course(): void
    {
        $this->actingAs($this->adminUser, 'admin');

        $category = Category::factory()->create();

        $response = $this->post(route('admin_store', ['section' => 'courses']), [
            'category_id' => $category->id,
            'title' => 'Corso Test',
            'date_start' => '15-04-2026',
            'date_end' => '20-04-2026',
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('courses', [
            'title' => 'Corso Test',
            'category_id' => $category->id,
        ]);
    }

    #[Test]
    public function it_validates_required_fields(): void
    {
        $this->actingAs($this->adminUser, 'admin');

        $response = $this->post(route('admin_store', ['section' => 'courses']), []);

        $response->assertSessionHasErrors(['title', 'date_start']);
    }

    #[Test]
    public function it_can_update_a_course(): void
    {
        $this->actingAs($this->adminUser, 'admin');

        $course = Course::factory()->create();

        $response = $this->post(route('admin_update', ['section' => 'courses', 'id' => $course->id]), [
            'category_id' => $course->category_id,
            'title' => 'Corso Aggiornato',
            'date_start' => '20-05-2026',
            'date_end' => '25-05-2026',
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => 'Corso Aggiornato',
        ]);
    }

    #[Test]
    public function it_can_delete_a_course(): void
    {
        $this->actingAs($this->adminUser, 'admin');

        $course = Course::factory()->create();

        $this->deleteJson(route('admin.api.delete', ['section' => 'courses', 'id' => $course->id]));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    #[Test]
    public function it_can_filter_courses_by_category(): void
    {
        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        Course::factory()->count(2)->create(['category_id' => $category1->id]);
        Course::factory()->count(3)->create(['category_id' => $category2->id]);

        $this->assertCount(2, Course::query()->byCategory($category1->id)->get());
        $this->assertCount(3, Course::query()->byCategory($category2->id)->get());
    }
}
