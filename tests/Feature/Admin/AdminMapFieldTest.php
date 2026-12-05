<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Example;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The `Example` map field: the Vue picker posts `lat` and `lng`, which
 * the form stores and hands back to the picker on reopening.
 */
class AdminMapFieldTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminOption = $this->getAdminOptionSetUp();
        $adminUser = AdminUser::factory()->create();
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }

    #[Test]
    public function an_example_position_is_chosen_saved_and_reopened(): void
    {
        $response = $this->post(route('admin_store', ['section' => 'examples']), [
            ...$this->requiredFields(),
            'lat' => '45.6951822',
            'lng' => '9.6714131',
        ]);

        $response->assertSessionHasNoErrors();

        $example = Example::query()->latest('id')->firstOrFail();
        $this->assertEquals(45.6951822, $example->lat);
        $this->assertEquals(9.6714131, $example->lng);

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertStatus(200);
        $this->assertEquals(45.6951822, $this->renderedAttribute($response, 'data-lat'));
        $this->assertEquals(9.6714131, $this->renderedAttribute($response, 'data-lng'));
    }

    #[Test]
    public function an_example_without_a_position_opens_the_picker_empty(): void
    {
        $example = Example::factory()->create();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertStatus(200);
        $this->assertSame('', $this->renderedAttribute($response, 'data-lat'));
        $this->assertSame('', $this->renderedAttribute($response, 'data-lng'));
    }

    #[Test]
    public function coordinates_outside_the_globe_are_rejected(): void
    {
        $example = Example::factory()->create(['lat' => 45.5, 'lng' => 9.5]);

        $response = $this->post(route('admin_update', ['section' => 'examples', 'id' => $example->id]), [
            ...$this->requiredFields(),
            'lat' => '91',
            'lng' => '-181',
        ]);

        $response->assertSessionHasErrors(['lat', 'lng']);
        $this->assertEquals(45.5, $example->fresh()->lat);
        $this->assertEquals(9.5, $example->fresh()->lng);
    }

    /**
     * @return array<string, mixed>
     */
    private function requiredFields(): array
    {
        return [
            'title' => 'Example',
            'title_it' => 'Esempio',
            'article_2_id' => Article::factory()->create()->id,
            'sort' => 1,
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
        ];
    }

    /**
     * The value of an attribute on the map field, or null when the form has no map field at all.
     */
    private function renderedAttribute(TestResponse $response, string $attribute): ?string
    {
        $matched = preg_match('/data-admin-map[^>]*'.$attribute.'="([^"]*)"/s', $response->getContent(), $matches);

        return $matched ? $matches[1] : null;
    }
}
