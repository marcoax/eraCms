<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Media;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AjaxMediaSortListTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_saves_the_gallery_order_in_steps_of_ten(): void
    {
        $this->actingAsAdmin();
        [$first, $second, $third] = $this->imagesOf($example = Example::factory()->create(), 3);

        $this->post($this->sortUrl($example), ['media' => [$third->id, $first->id, $second->id]])->assertOk();

        $this->assertSame(10, $third->fresh()->sort);
        $this->assertSame(20, $first->fresh()->sort);
        $this->assertSame(30, $second->fresh()->sort);
    }

    #[Test]
    public function it_keeps_the_saved_order_when_an_item_is_missing(): void
    {
        $this->actingAsAdmin();
        [$first, $second] = $this->imagesOf($example = Example::factory()->create(), 2, ['sort' => 50]);

        $this->post($this->sortUrl($example), ['media' => [$second->id, $first->id, 999999]])->assertNotFound();

        $this->assertSame(50, $first->fresh()->sort);
        $this->assertSame(50, $second->fresh()->sort);
    }

    #[Test]
    public function it_no_longer_saves_the_order_through_a_get_request(): void
    {
        $this->actingAsAdmin();
        [$first, $second] = $this->imagesOf($example = Example::factory()->create(), 2, ['sort' => 50]);

        $this->get($this->sortUrl($example).'?'.http_build_query(['media' => [$second->id, $first->id]]))->assertRedirect();

        $this->assertSame(50, $first->fresh()->sort);
        $this->assertSame(50, $second->fresh()->sort);
    }

    #[Test]
    public function a_guest_cannot_save_the_gallery_order(): void
    {
        [$first, $second] = $this->imagesOf($example = Example::factory()->create(), 2, ['sort' => 50]);

        $this->post($this->sortUrl($example), ['media' => [$second->id, $first->id]])
            ->assertRedirect(route('admin_login'));

        $this->assertSame(50, $first->fresh()->sort);
        $this->assertSame(50, $second->fresh()->sort);
    }

    private function actingAsAdmin(): void
    {
        $admin = AdminUser::factory()->create(['locale' => 'it']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return list<Media>
     */
    private function imagesOf(Example $example, int $count, array $attributes = []): array
    {
        return Media::factory()->count($count)->create(['model_type' => Example::class, 'model_id' => $example->id, 'collection_name' => 'images', ...$attributes])->all();
    }

    private function sortUrl(Example $example): string
    {
        return '/'.config('eraCms.admin.option.path')."/api/updateMediaSortList/examples/{$example->id}/images";
    }
}
