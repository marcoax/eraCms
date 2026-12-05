<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminLocaleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_admin_locale_follows_the_logged_in_user(): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        app()->setLocale('it');

        $this->actingAs($adminUser, 'admin')->get(route('admin_dashboard'))->assertOk();

        $this->assertSame('en', app()->getLocale());
    }

    #[Test]
    public function each_admin_user_gets_their_own_locale(): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);

        $this->actingAs($adminUser, 'admin')->get(route('admin_dashboard'));

        $this->assertSame('it', app()->getLocale());
    }
}
