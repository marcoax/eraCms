<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSectionFileViewTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_serves_the_file_a_record_field_holds(): void
    {
        Storage::fake('images');
        $widget = Widget::factory()->create(['image' => 'brochure.txt']);
        Storage::disk('images')->put($widget->getMediaFolder().'/brochure.txt', 'the file body');

        $response = $this->actingAs($this->superUser(), 'admin')
            ->get(route('file_view', ['section' => 'widgets', 'id' => $widget->id, 'key' => 'image']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertHeader('Content-Disposition', 'inline; filename="brochure.txt"');
        $this->assertSame('the file body', $response->getContent());
    }

    #[Test]
    public function it_returns_not_found_when_the_file_is_missing_from_the_disk(): void
    {
        Storage::fake('images');
        $widget = Widget::factory()->create(['image' => 'gone.txt']);

        $response = $this->actingAs($this->superUser(), 'admin')
            ->get(route('file_view', ['section' => 'widgets', 'id' => $widget->id, 'key' => 'image']));

        $response->assertNotFound();
    }

    #[Test]
    public function it_returns_not_found_when_the_record_holds_no_file(): void
    {
        Storage::fake('images');
        $widget = Widget::factory()->create(['image' => '']);

        $response = $this->actingAs($this->superUser(), 'admin')
            ->get(route('file_view', ['section' => 'widgets', 'id' => $widget->id, 'key' => 'image']));

        $response->assertNotFound();
    }

    private function superUser(): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));

        return $adminUser;
    }
}
