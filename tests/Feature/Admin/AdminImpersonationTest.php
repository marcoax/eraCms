<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Admin\Service\Impersonator;
use App\Models\AdminUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminImpersonationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_administrator_who_is_not_a_super_user_is_turned_away(): void
    {
        $operator = $this->adminWithRole('admin');
        $target = $this->adminWithRole('user');

        $response = $this->actingAs($operator, 'admin')
            ->post(route('impersonate_admin', ['id' => $target->getKey()]));

        $response->assertRedirect(admin_resolve_path());
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function a_super_user_impersonating_an_administrator_becomes_that_administrator(): void
    {
        $operator = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');

        $response = $this->actingAs($operator, 'admin')
            ->post(route('impersonate_admin', ['id' => $target->getKey()]));

        $response->assertRedirect(url(admin_resolve_path()));
        $this->assertSame($target->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function a_get_request_cannot_start_impersonation(): void
    {
        $operator = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');

        $response = $this->actingAs($operator, 'admin')
            ->get(route('impersonate_admin', ['id' => $target->getKey()]));

        $response->assertRedirect(url_locale('/'));
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function stopping_restores_the_original_administrator(): void
    {
        $operator = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');

        $this->actingAs($operator, 'admin')
            ->post(route('impersonate_admin', ['id' => $target->getKey()]));

        $response = $this->post(route('impersonate_stop'));

        $response->assertRedirect(url(admin_resolve_path()));
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function a_super_user_impersonating_a_front_end_user_lands_on_the_reserved_area(): void
    {
        $operator = $this->adminWithRole('su');
        $target = User::factory()->create();

        $response = $this->actingAs($operator, 'admin')
            ->post(route('impersonate_user', ['id' => $target->getKey()]));

        $response->assertRedirect(url_locale(route('user.dashboard')));
        $this->assertSame($target->getKey(), Auth::guard('web')->id());
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function stopping_a_front_end_impersonation_ends_the_front_end_session(): void
    {
        $operator = $this->adminWithRole('su');
        $target = User::factory()->create();

        $this->actingAs($operator, 'admin')
            ->post(route('impersonate_user', ['id' => $target->getKey()]));

        $response = $this->post(route('impersonate_stop'));

        $response->assertRedirect(url(admin_resolve_path()));
        $this->assertNull(Auth::guard('web')->id());
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function stopping_a_front_end_impersonation_preserves_the_users_remember_token(): void
    {
        $operator = $this->adminWithRole('su');
        $target = User::factory()->create(['remember_token' => 'existing-remember-token']);

        $this->actingAs($operator, 'admin')
            ->post(route('impersonate_user', ['id' => $target->getKey()]));

        $this->post(route('impersonate_stop'));

        $this->assertSame('existing-remember-token', $target->fresh()->getRememberToken());
    }

    #[Test]
    public function stopping_without_an_impersonation_in_progress_is_forbidden(): void
    {
        $operator = $this->adminWithRole('su');

        $response = $this->actingAs($operator, 'admin')->post(route('impersonate_stop'));

        $response->assertForbidden();
    }

    /**
     * Nesting is reached through a front-end impersonation, which leaves the
     * operator's own `su` identity on the admin guard and so gets past the
     * middleware — the case where only the rule can refuse it.
     */
    #[Test]
    public function a_second_impersonation_is_refused(): void
    {
        $operator = $this->adminWithRole('su');
        $user = User::factory()->create();
        $target = $this->adminWithRole('admin');

        $this->actingAs($operator, 'admin')
            ->post(route('impersonate_user', ['id' => $user->getKey()]));

        $response = $this->post(route('impersonate_admin', ['id' => $target->getKey()]));

        $response->assertForbidden();
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
        $this->assertSame($user->getKey(), Auth::guard('web')->id());
    }

    #[Test]
    public function impersonating_an_account_that_does_not_exist_is_not_found(): void
    {
        $operator = $this->adminWithRole('su');

        $response = $this->actingAs($operator, 'admin')
            ->post(route('impersonate_admin', ['id' => 999999]));

        $response->assertNotFound();
    }

    #[Test]
    public function a_non_numeric_id_does_not_match_the_route(): void
    {
        $operator = $this->adminWithRole('su');

        $response = $this->actingAs($operator, 'admin')
            ->post(admin_resolve_route('/impersonate/adminusers/abc'));

        $response->assertMethodNotAllowed();
        $this->assertSame($operator->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function the_list_offers_impersonation_exactly_where_the_start_route_allows_it(): void
    {
        $operator = $this->adminWithRole('su');
        $peer = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');
        $this->actingAs($operator, 'admin');

        $rows = collect($this->getJson(route('admin_list_data', ['section' => 'adminusers']))->assertOk()->json('data.rows'))->keyBy('id');

        // The permitted target goes last: starting the session withdraws every other offer.
        foreach (['own row' => $operator, 'another super user' => $peer, 'an administrator' => $target] as $case => $candidate) {
            $offered = in_array('impersonate', array_column($rows[$candidate->id]['actions'], 'key'), true);
            $status = $this->post(route('impersonate_admin', ['id' => $candidate->id]))->status();
            $this->assertContains($status, [302, 403], 'The start route neither redirected nor refused '.$case.'.');
            $allowed = $status === 302;
            $this->assertSame($allowed, $offered, 'The list and the start route disagree on '.$case.'.');
        }
        $this->assertSame($target->getKey(), Auth::guard('admin')->id());
    }

    #[Test]
    public function the_banner_offers_the_way_back_while_impersonating(): void
    {
        $operator = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');
        $target->update(['first_name' => "D'Angelo", 'last_name' => 'Admin']);

        $this->actingAs($operator, 'admin')
            ->post(route('impersonate_admin', ['id' => $target->getKey()]));

        $response = $this->get(route('admin_dashboard'));

        $response->assertOk();
        $response->assertSee(route('impersonate_stop'), false);
        $response->assertSee($target->full_name);
    }

    #[Test]
    public function the_banner_names_the_impersonated_front_end_user(): void
    {
        $operator = $this->adminWithRole('su');
        $target = User::factory()->create([
            'firstname' => "D'Angelo",
            'lastname' => 'User',
        ]);

        app(Impersonator::class)->startUser($operator, $target);

        $html = $this->blade('<x-impersonation-banner />');

        $html->assertSee($target->name);
        $html->assertSee(route('impersonate_stop'), false);
    }

    #[Test]
    public function the_banner_renders_nothing_without_an_impersonation(): void
    {
        $html = $this->blade('<x-impersonation-banner />');

        $html->assertDontSee('impersonation-banner', false);
    }

    #[Test]
    public function the_log_bounds_the_window_of_a_borrowed_identity(): void
    {
        Log::spy();
        $operator = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');

        $this->actingAs($operator, 'admin')
            ->post(route('impersonate_admin', ['id' => $target->getKey()]));
        $this->post(route('impersonate_stop'));

        $bothIds = fn (array $context) => $context['impersonator_id'] === $operator->getKey()
            && $context['impersonated_id'] === $target->getKey()
            && $context['guard'] === 'admin';

        Log::shouldHaveReceived('info')->with('Impersonation started', Mockery::on($bothIds))->once();
        Log::shouldHaveReceived('info')->with('Impersonation stopped', Mockery::on($bothIds))->once();
    }

    #[Test]
    public function the_banner_is_absent_outside_an_impersonation(): void
    {
        $operator = $this->adminWithRole('su');

        $response = $this->actingAs($operator, 'admin')->get(route('admin_dashboard'));

        $response->assertOk();
        $response->assertDontSee(route('impersonate_stop'), false);
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::firstOrCreate(
            ['name' => $role],
            ['display_name' => $role, 'level' => 1],
        ));

        return $adminUser;
    }
}
