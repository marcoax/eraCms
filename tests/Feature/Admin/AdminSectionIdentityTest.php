<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Role;
use App\Models\Social;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Two Admin Sections may configure the same model (`custom_resources` and
 * `examples` both name `Example`). A request that targets a section keeps it:
 * its roles decide access, and its saves land back in it.
 *
 * `private_socials` is a synthetic second section on `Social`, closed to
 * everyone but super users, while the shipped `socials` section is open.
 */
class AdminSectionIdentityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('eraCms.admin.list.section.private_socials', [
            ...config('eraCms.admin.list.section.socials'),
            'roles' => ['su'],
            'list_query_string_parameters' => ['title'],
        ]);
    }

    #[Test]
    public function saving_a_record_returns_to_the_section_it_was_opened_in(): void
    {
        $social = Social::factory()->create();

        $response = $this->actingAs($this->adminWithRole('su'), 'admin')
            ->from(route('admin_list', ['section' => 'private_socials']).'?title=face&unlisted=x')
            ->post(route('admin_update', ['section' => 'private_socials', 'id' => $social->id]), $this->payload());

        $response->assertRedirect(url(admin_resolve_path().'/edit/private_socials/'.$social->id.'?title=face'));
    }

    #[Test]
    public function creating_and_deleting_return_to_the_section_they_target(): void
    {
        $admin = $this->adminWithRole('su');

        $this->actingAs($admin, 'admin')
            ->post(route('admin_store', ['section' => 'private_socials']), $this->payload())
            ->assertRedirect(url(admin_resolve_path().'/edit/private_socials/'.Social::query()->sole()->id));

        $this->actingAs($admin, 'admin')
            ->deleteJson(route('admin.api.delete', ['section' => 'private_socials', 'id' => Social::query()->sole()->id]))
            ->assertOk()->assertJsonPath('data.redirect', url(admin_resolve_path().'/list/private_socials'));
    }

    #[Test]
    public function the_canonical_section_url_keeps_its_own_destination(): void
    {
        $social = Social::factory()->create();

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->post(route('admin_update', ['section' => 'socials', 'id' => $social->id]), $this->payload())
            ->assertRedirect(ma_get_admin_edit_url($social));
    }

    #[Test]
    public function the_edit_form_of_a_section_sharing_its_model_posts_to_that_section(): void
    {
        $example = Example::factory()->create();
        $admin = $this->adminWithRole('su');

        $page = $this->actingAs($admin, 'admin')
            ->get(route('admin_edit', ['section' => 'custom_resources', 'id' => $example->id]))
            ->assertOk()
            ->assertSee('action="'.url(admin_resolve_path().'/edit/custom_resources/'.$example->id).'"', false);

        // the back button, the breadcrumb and the sidebar link all return to the section
        $this->assertSame(3, substr_count($page->getContent(), 'href="'.url(admin_resolve_path().'/list/custom_resources').'"'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]))
            ->assertOk()
            ->assertSee('action="'.ma_get_admin_edit_url($example).'"', false);
    }

    #[Test]
    public function navigation_keeps_distinct_return_keys_for_sections_sharing_a_model(): void
    {
        config([
            'eraCms.admin.list.section.socials.list_query_string_parameters' => ['is_active'],
            'eraCms.admin.list.section.socials.actions.create' => 1,
            'eraCms.admin.list.section.private_socials.actions.create' => 1,
        ]);
        $this->actingAs($this->adminWithRole('su'), 'admin');
        $social = Social::factory()->create(['title' => 'Facebook']);
        foreach (['private_socials' => ['title' => 'Face'], 'socials' => ['is_active' => '1']] as $section => $allowed) {
            $snapshot = $this->getJson(route('admin_list_data', ['section' => $section, 'title' => 'Face', 'is_active' => '1']))->assertOk();
            $create = collect($snapshot->json('data.actions'))->firstWhere('key', 'create');
            parse_str(parse_url($create['url'], PHP_URL_QUERY), $query);
            $this->assertSame($allowed, $query);
            $page = $this->get(route('admin_edit', ['section' => $section, 'id' => $social->id] + $query))->assertOk();
            $return = e(route('admin_list', ['section' => $section] + $query));
            $this->assertSame(3, substr_count($page->getContent(), 'href="'.$return.'"'));
            $this->from($create['url'])->post(route('admin_store', ['section' => $section]), $this->payload())
                ->assertRedirect(route('admin_edit', ['section' => $section, 'id' => Social::query()->latest('id')->firstOrFail()->id] + $query));
            $this->from(route('admin_edit', ['section' => $section, 'id' => $social->id] + $query))
                ->post(route('admin_update', ['section' => $section, 'id' => $social->id]), $this->payload())
                ->assertRedirect(route('admin_edit', ['section' => $section, 'id' => $social->id] + $query));
        }
        $this->from(route('admin_edit', ['section' => 'private_socials', 'id' => $social->id, 'title' => 'Face']))
            ->deleteJson(route('admin.api.delete', ['section' => 'private_socials', 'id' => $social->id, 'title' => 'Face']))
            ->assertOk()->assertJsonPath('data.redirect', route('admin_list', ['section' => 'private_socials', 'title' => 'Face']));
    }

    #[Test]
    public function quick_edit_answers_to_the_roles_of_the_section_it_targets(): void
    {
        $social = Social::factory()->create(['title' => 'Before']);
        $admin = $this->adminWithRole('admin');

        $this->actingAs($admin, 'admin')
            ->postJson($this->crudUrl('update', $social->id, 'private_socials'), $this->payload(['title' => 'Private']))
            ->assertForbidden();
        $this->assertSame('Before', $social->fresh()->title);

        $this->actingAs($admin, 'admin')
            ->getJson($this->crudUrl('edit', $social->id, 'private_socials'))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->postJson($this->crudUrl('update', $social->id, 'socials'), $this->payload(['title' => 'Public']))
            ->assertOk()
            ->assertJsonPath('status', 'OK');
        $this->assertSame('Public', $social->fresh()->title);
    }

    #[Test]
    public function quick_edit_rejects_a_section_that_does_not_configure_the_model(): void
    {
        $social = Social::factory()->create();

        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->getJson($this->crudUrl('edit', $social->id, 'faqs'))
            ->assertNotFound();

        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->getJson($this->crudUrl('edit', $social->id, 'unknown_section'))
            ->assertNotFound();
    }

    #[Test]
    public function quick_edit_without_a_section_is_refused(): void
    {
        $social = Social::factory()->create(['title' => 'Before']);
        $target = $this->adminWithRole('admin');
        $su = $this->adminWithRole('su');

        $this->actingAs($su, 'admin')
            ->postJson(route('admin.crud.update', ['model' => 'Social', 'id' => $social->id]), $this->payload(['title' => 'Saved']))
            ->assertNotFound();
        $this->actingAs($su, 'admin')
            ->getJson(url(admin_resolve_path()."/api/edit/AdminUser/{$target->id}"))
            ->assertNotFound();
        $this->actingAs($su, 'admin')
            ->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'id' => $social->id]))
            ->assertNotFound();
        $this->actingAs($su, 'admin')
            ->postJson(route('admin.crud.create', ['model' => 'Social']), $this->payload(['title' => 'Created']))
            ->assertNotFound();

        $this->assertSame('Before', $social->fresh()->title);
        $this->assertSame(1, Social::count());
    }

    #[Test]
    public function quick_edit_never_reaches_a_super_user_for_anyone_but_a_super_user(): void
    {
        $superUser = $this->adminWithRole('su');

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->getJson($this->crudUrl('edit', $superUser->id, 'adminusers', 'AdminUser'))
            ->assertForbidden();
    }

    private function crudUrl(string $action, int $id, string $section, string $model = 'Social'): string
    {
        return url(admin_resolve_path()."/api/{$action}/{$model}/{$id}").'?section='.$section;
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(
            Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10])
        );

        return $adminUser;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Facebook',
            'icon' => 'facebook',
            'link' => 'https://example.test/facebook',
            'sort' => 1,
        ], $overrides);
    }
}
