<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\HpSlider;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HpSliderValidationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function modal_saves_reject_an_empty_title_without_writing(bool $updating): void
    {
        $this->signIn();
        $slider = $updating ? HpSlider::factory()->create(['title' => 'Original title']) : null;

        $this->postJson(route($updating ? 'admin.crud.update' : 'admin.crud.create', [
            'section' => 'hpsliders', 'model' => 'HpSlider', 'id' => $slider?->id,
        ]), ['title' => ''])->assertUnprocessable()->assertJsonValidationErrors('title');

        $this->assertDatabaseCount('hpsliders', $updating ? 1 : 0);
        if ($slider) {
            $this->assertSame('Original title', $slider->fresh()->title);
        }
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function full_page_saves_reject_an_empty_title_without_writing(bool $updating): void
    {
        $this->signIn();
        $slider = $updating ? HpSlider::factory()->create(['title' => 'Original title']) : null;

        $this->post(route($updating ? 'admin_update' : 'admin_store', [
            'section' => 'hpsliders', 'id' => $slider?->id,
        ]), ['title' => ''])->assertSessionHasErrors('title');

        $this->assertDatabaseCount('hpsliders', $updating ? 1 : 0);
        if ($slider) {
            $this->assertSame('Original title', $slider->fresh()->title);
        }
    }

    private function signIn(): void
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }
}
