<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\News;
use App\Models\Role;
use App\Models\Social;
use App\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The duplication and the file view answer to the roles of their
 * section, like every other route that reaches a section record.
 */
class AdminSectionRouteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function duplicating_is_closed_to_a_role_the_section_does_not_allow(): void
    {
        $role = Role::factory()->create(['name' => 'editor', 'level' => 1]);

        $response = $this->actingAs($this->adminWithRole('user'), 'admin')
            ->post(route('admin_duplicate', ['section' => 'roles', 'id' => $role->id]));

        $response->assertRedirect(admin_resolve_path());
        $this->assertSame(1, Role::query()->where('name', 'like', 'editor%')->count());
    }

    #[Test]
    public function reading_a_file_is_closed_to_a_role_the_section_does_not_allow(): void
    {
        Storage::fake('images');
        $widget = Widget::factory()->create(['image' => 'brochure.txt']);
        Storage::disk('images')->put($widget->getMediaFolder().'/brochure.txt', 'the file body');
        config()->set('eraCms.admin.list.section.widgets.roles', ['su']);

        $response = $this->actingAs($this->adminWithRole('user'), 'admin')
            ->get(route('file_view', ['section' => 'widgets', 'id' => $widget->id, 'key' => 'image']));

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function duplicating_stays_open_to_a_role_the_section_allows(): void
    {
        $news = News::factory()->create();

        $response = $this->actingAs($this->adminWithRole('user'), 'admin')
            ->post(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]));

        $response->assertRedirect(ma_get_admin_edit_url(News::query()->whereKeyNot($news->id)->sole()));
    }

    #[Test]
    #[TestWith(['su'])]
    #[TestWith(['user'])]
    public function a_disabled_page_copy_refuses_even_a_super_user(string $role): void
    {
        config()->set('eraCms.admin.list.section.news.actions.copy', 0);
        $news = News::factory()->create();

        $this->actingAs($this->adminWithRole($role), 'admin')
            ->post(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]))
            ->assertRedirect(admin_resolve_path());

        $this->assertDatabaseCount('news', 1);
        $this->assertModelExists($news);
    }

    #[Test]
    public function page_copy_refuses_a_section_role_excluded_by_the_action(): void
    {
        config()->set('eraCms.admin.list.section.news.actions.copy', ['roles' => ['admin']]);
        $news = News::factory()->create();

        $this->actingAs($this->adminWithRole('user'), 'admin')
            ->post(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]))
            ->assertRedirect(admin_resolve_path());

        $this->assertDatabaseCount('news', 1);
    }

    #[Test]
    public function page_copy_accepts_the_role_granted_by_the_action(): void
    {
        config()->set('eraCms.admin.list.section.news.actions.copy', ['roles' => ['admin']]);
        $news = News::factory()->create();

        $response = $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->post(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]));

        $clone = News::query()->whereKeyNot($news->id)->sole();
        $response->assertRedirect(ma_get_admin_edit_url($clone));
        $this->assertModelExists($news);
    }

    #[Test]
    #[TestWith(['su'])]
    #[TestWith(['user'])]
    public function a_disabled_modal_copy_returns_403_even_to_a_super_user(string $role): void
    {
        config([
            'eraCms.admin.list.section.socials.actions.copy' => 1,
            'eraCms.admin.list.section.socials.actions.copy-modal' => 0,
        ]);
        $social = Social::factory()->create(['title' => 'Original']);

        $this->actingAs($this->adminWithRole($role), 'admin')
            ->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => $social->id]))
            ->assertForbidden();

        $this->assertDatabaseCount('socials', 1);
        $this->assertSame('Original', $social->fresh()->title);
    }

    #[Test]
    public function modal_copy_returns_403_for_a_section_role_excluded_by_the_action(): void
    {
        config()->set('eraCms.admin.list.section.socials.actions.copy-modal', ['roles' => ['admin']]);
        $social = Social::factory()->create(['title' => 'Original']);

        $this->actingAs($this->adminWithRole('user'), 'admin')
            ->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => $social->id]))
            ->assertForbidden();

        $this->assertDatabaseCount('socials', 1);
        $this->assertSame('Original', $social->fresh()->title);
    }

    #[Test]
    public function modal_copy_accepts_the_action_role_independently_of_page_copy(): void
    {
        config([
            'eraCms.admin.list.section.socials.actions.copy' => 0,
            'eraCms.admin.list.section.socials.actions.copy-modal' => ['roles' => ['admin']],
        ]);
        $social = Social::factory()->create(['title' => 'Original']);

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => $social->id]))
            ->assertOk()->assertJsonPath('data.title', 'Original')->assertJsonPath('data.id', null);

        $this->assertDatabaseCount('socials', 1);
        $this->assertSame('Original', $social->fresh()->title);
    }

    #[Test]
    public function copy_uses_the_action_of_the_target_section_when_sections_share_a_model(): void
    {
        config([
            'eraCms.admin.list.section.socials.actions.copy' => 1,
            'eraCms.admin.list.section.socials.actions.copy-modal' => 1,
            'eraCms.admin.list.section.private_socials' => [
                ...config('eraCms.admin.list.section.socials'),
                'actions' => ['copy' => 0, 'copy-modal' => 0],
            ],
        ]);
        $social = Social::factory()->create(['title' => 'Original']);
        $this->actingAs($this->adminWithRole('user'), 'admin');

        $this->post(route('admin_duplicate', ['section' => 'private_socials', 'id' => $social->id]))
            ->assertRedirect(admin_resolve_path());
        $this->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'private_socials', 'id' => $social->id]))
            ->assertForbidden();
        $this->assertDatabaseCount('socials', 1);

        $this->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => $social->id]))
            ->assertOk()->assertJsonPath('data.title', 'Original');
        $this->post(route('admin_duplicate', ['section' => 'socials', 'id' => $social->id]))
            ->assertRedirect(route('admin_edit', ['section' => 'socials', 'id' => Social::query()->whereKeyNot($social->id)->sole()->id]));
    }

    #[Test]
    public function reading_a_file_stays_open_to_a_role_the_section_allows(): void
    {
        Storage::fake('images');
        $widget = Widget::factory()->create(['image' => 'brochure.txt']);
        Storage::disk('images')->put($widget->getMediaFolder().'/brochure.txt', 'the file body');

        $response = $this->actingAs($this->adminWithRole('user'), 'admin')
            ->get(route('file_view', ['section' => 'widgets', 'id' => $widget->id, 'key' => 'image']));

        $response->assertOk();
        $this->assertSame('the file body', $response->getContent());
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
