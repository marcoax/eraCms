<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSectionAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_unknown_section_redirects_to_the_dashboard(): void
    {
        $adminUser = $this->createAdminUserWithRole('su');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_list', ['section' => 'nonexistent']));

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function a_section_without_the_required_role_redirects_to_the_dashboard(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_list', ['section' => 'media']));

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function editing_a_section_the_role_allows_is_not_blocked(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_list', ['section' => 'widgets']));

        $response->assertOk();
    }

    #[Test]
    public function an_admin_user_can_edit_their_own_profile(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_edit', ['section' => 'adminusers', 'id' => $adminUser->id]));

        $response->assertOk();
    }

    #[Test]
    public function the_own_profile_links_back_to_the_list_only_for_a_role_that_can_open_it(): void
    {
        $listUrl = url(admin_resolve_path().'/list/adminusers');

        foreach (['user' => false, 'admin' => true] as $role => $linksBack) {
            $adminUser = $this->createAdminUserWithRole($role);

            $html = $this->actingAs($adminUser, 'admin')
                ->get(route('admin_edit', ['section' => 'adminusers', 'id' => $adminUser->id]))
                ->assertOk()
                ->getContent();

            $this->assertSame($linksBack, str_contains($html, 'href="'.$listUrl.'"'), $role);
            // With nothing to list, the actions box is not rendered empty.
            $this->assertSame($linksBack, str_contains($html, 'id="edit-sidebar"'), $role);
        }
    }

    #[Test]
    public function an_admin_user_cannot_edit_another_profile(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');
        $other = AdminUser::factory()->create(['locale' => 'en']);

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_edit', ['section' => 'adminusers', 'id' => $other->id]));

        $response->assertRedirect(admin_resolve_path());
    }

    /**
     * No section ships the Shop model today, so the rule is pinned against a
     * synthetic section rather than the shipped configuration.
     */
    #[Test]
    public function a_non_admin_cannot_list_a_shop_section(): void
    {
        Config::set('eraCms.admin.list.section.shops', ['model' => 'Shop']);
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_list', ['section' => 'shops']));

        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function an_admin_user_with_admin_role_can_access_to_admin_user_list(): void
    {
        $adminUser = $this->createAdminUserWithRole('admin');
        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_list', ['section' => 'adminusers']));
        $response->assertOk();
    }

    #[Test]
    public function an_admin_user_with_user_role_cannot_access_to_admin_user_list(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');
        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_list', ['section' => 'adminusers']));
        $response->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function admin_role_only_sees_tools_for_accessible_sections(): void
    {
        $adminUser = $this->createAdminUserWithRole('admin');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_dashboard'));

        $response->assertOk();

        $response->assertSee(
            'href="'.ma_get_admin_list_url('adminusers').'"',
            escape: false,
        );
        $response->assertSee(
            'href="'.ma_get_admin_list_url('settings').'"',
            escape: false,
        );

        $response->assertDontSee(
            'href="'.ma_get_admin_list_url('domains').'"',
            escape: false,
        );
        $response->assertDontSee(
            'href="'.ma_get_admin_list_url('countries').'"',
            escape: false,
        );
        $response->assertDontSee(
            'href="'.ma_get_admin_list_url('roles').'"',
            escape: false,
        );
    }

    #[Test]
    public function su_role_sees_all_tools_in_configured_order(): void
    {
        $adminUser = $this->createAdminUserWithRole('su');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_dashboard'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'href="'.ma_get_admin_list_url('adminusers').'"',
            'href="'.ma_get_admin_list_url('settings').'"',
            'href="'.ma_get_admin_list_url('domains').'"',
            'href="'.ma_get_admin_list_url('countries').'"',
            'href="'.ma_get_admin_list_url('roles').'"',
        ], escape: false);
    }

    #[Test]
    public function user_role_does_not_see_the_tools_menu(): void
    {
        $adminUser = $this->createAdminUserWithRole('user');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_dashboard'));

        $response->assertOk();
        $response->assertDontSeeText(trans('admin.label.tools'));
        $response->assertDontSee([
            'href="'.ma_get_admin_list_url('adminusers').'"',
            'href="'.ma_get_admin_list_url('settings').'"',
            'href="'.ma_get_admin_list_url('domains').'"',
            'href="'.ma_get_admin_list_url('countries').'"',
            'href="'.ma_get_admin_list_url('roles').'"',
        ], escape: false);
    }

    #[Test]
    public function the_admin_user_list_hides_super_users_from_an_admin_role(): void
    {
        $adminUser = $this->createAdminUserWithRole('admin');
        $superUser = $this->createAdminUserWithRole('su');

        $response = $this->actingAs($adminUser, 'admin')
            ->getJson(route('admin_list_data', ['section' => 'adminusers']));

        $response->assertOk();
        $response->assertSee($adminUser->email);
        $response->assertDontSee($superUser->email);
    }

    #[Test]
    public function an_admin_role_cannot_open_the_profile_of_a_super_user(): void
    {
        $adminUser = $this->createAdminUserWithRole('admin');
        $superUser = $this->createAdminUserWithRole('su');

        $response = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_edit', ['section' => 'adminusers', 'id' => $superUser->id]));

        $response->assertRedirect(admin_resolve_path());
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
