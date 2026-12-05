<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Admin\Service\Impersonator;
use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminLogoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function post_logs_out_the_administrator_and_invalidates_the_session(): void
    {
        $admin = AdminUser::factory()->create();
        $this->actingAs($admin, 'admin')->withSession(['_token' => 'old-token', 'cart' => 123]);
        $sessionId = session()->getId();

        $response = $this->post(route('admin_logout'));

        $response->assertRedirect(url(admin_resolve_path()));
        $this->assertGuest('admin');
        $response->assertSessionMissing('cart');
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame('old-token', session()->token());
    }

    #[Test]
    public function get_does_not_log_out_the_administrator(): void
    {
        $admin = AdminUser::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin_logout'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    #[Test]
    public function admin_logout_ends_the_web_login_without_rotating_its_remember_token(): void
    {
        $admin = AdminUser::factory()->create();
        $user = User::factory()->create(['remember_token' => 'existing-remember-token']);
        $this->actingAs($admin, 'admin');
        Auth::guard('web')->login($user, true);

        $response = $this->post(route('admin_logout'));

        $response->assertRedirect(url(admin_resolve_path()));
        $this->assertGuest('admin');
        $this->assertGuest('web');
        $this->assertSame('existing-remember-token', $user->fresh()->getRememberToken());
        $this->assertFalse(app('cookie')->hasQueued(Auth::guard('web')->getRecallerName()));
    }

    #[Test]
    public function admin_logout_ends_frontend_impersonation_and_removes_its_state(): void
    {
        $admin = AdminUser::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($admin, 'admin');
        app(Impersonator::class)->startUser($admin, $user);

        $response = $this->post(route('admin_logout'));

        $this->assertGuest('admin');
        $this->assertGuest('web');
        $response->assertSessionMissing('impersonation');
    }

    #[Test]
    public function admin_logout_does_not_restore_the_operator_during_admin_impersonation(): void
    {
        $operator = AdminUser::factory()->create();
        $target = AdminUser::factory()->create();
        $this->actingAs($operator, 'admin');
        app(Impersonator::class)->startAdmin($operator, $target);

        $response = $this->post(route('admin_logout'));

        $this->assertGuest('admin');
        $response->assertSessionMissing('impersonation');
    }

    #[Test]
    public function navbar_renders_a_csrf_protected_logout_form(): void
    {
        $this->actingAs(AdminUser::factory()->create(), 'admin')->withSession(['_token' => 'logout-csrf-token']);

        $view = $this->view('admin.common.navbar');

        $document = new \DOMDocument;
        @$document->loadHTML((string) $view);
        $xpath = new \DOMXPath($document);
        $forms = $xpath->query('//form[@action="'.route('admin_logout').'"]');
        $this->assertCount(1, $forms);
        $form = $forms->item(0);
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $tokens = $xpath->query('.//input[@name="_token"]', $form);
        $this->assertCount(1, $tokens);
        $this->assertSame(session()->token(), $tokens->item(0)->getAttribute('value'));
        $view->assertDontSee('href="'.route('admin_logout').'"', false);
    }
}
