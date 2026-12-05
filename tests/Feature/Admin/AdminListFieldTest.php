<?php

namespace Tests\Feature\Admin;

use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Example;
use App\Models\Location;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The list's inline edit and the form's image clearing write one field through
 * `admin.api.list_field`, authorized like the form save of the section record.
 */
class AdminListFieldTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_article_publication_checkbox_moves_the_article_between_list_filters(): void
    {
        $this->signInAs('su');
        $article = Article::factory()->create(['is_active' => 1, 'it' => ['title' => 'Published']]);
        $draft = Article::factory()->create(['is_active' => 0, 'it' => ['title' => 'Draft']]);
        $list = fn (string $status): string => route('admin_list_data', ['section' => 'articles', 'is_active' => $status]);

        $this->getJson($list('1'))->assertOk()->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.id', (string) $article->id);
        $this->getJson($list('0'))->assertOk()->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.id', (string) $draft->id);

        $this->patchJson($this->url('articles', $article->id), ['field' => 'is_active', 'value' => '0'])->assertOk();

        $this->getJson($list('1'))->assertOk()->assertJsonCount(0, 'data.rows');
        $this->getJson($list('0'))->assertOk()->assertJsonCount(2, 'data.rows');
    }

    #[Test]
    public function an_admin_cannot_change_the_email_of_a_super_user(): void
    {
        $this->signInAs('admin');
        $superUser = $this->adminUserWithRole('su');
        $other = $this->adminUserWithRole('admin');

        $this->patchJson($this->url('adminusers', $superUser->id), ['field' => 'email', 'value' => 'taken@example.com'])
            ->assertForbidden();
        $this->patchJson($this->url('adminusers', $other->id), ['field' => 'email', 'value' => 'changed@example.com'])
            ->assertOk();

        $this->assertNotSame('taken@example.com', $superUser->fresh()->email);
        $this->assertSame('changed@example.com', $other->fresh()->email);
    }

    #[Test]
    public function a_section_the_user_has_no_role_on_is_forbidden(): void
    {
        $this->signInAs('user');
        $target = $this->adminUserWithRole('admin');

        $this->patchJson($this->url('adminusers', $target->id), ['field' => 'first_name', 'value' => 'Changed'])
            ->assertForbidden();

        $this->assertNotSame('Changed', $target->fresh()->first_name);
    }

    #[Test]
    public function a_field_outside_the_field_spec_is_unprocessable(): void
    {
        $this->signInAs('su');
        $article = Article::factory()->create();

        $this->patchJson($this->url('articles', $article->id), ['field' => 'created_by', 'value' => '99'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field');
        $this->patchJson($this->url('articles', $article->id), ['value' => '1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field');
    }

    #[Test]
    public function an_editable_list_column_the_form_does_not_show_is_writable(): void
    {
        $this->signInAs('su');
        $location = Location::factory()->create();

        $this->patchJson($this->url('locations', $location->id), ['field' => 'lat', 'value' => '45.5'])->assertOk();

        $this->assertEquals(45.5, $location->fresh()->lat);
    }

    /**
     * The admin's locale is the form's default locale: its panel carries the bare names
     * (`seo_title`), the other locales the suffixed ones (`seo_title_en`).
     */
    #[Test]
    public function the_bare_name_of_a_translated_field_writes_the_admin_locale_only(): void
    {
        $this->signInAs('su');
        $example = $this->translatedExample();

        $this->patchJson($this->url('examples', $example->id), ['field' => 'seo_title', 'value' => '', 'locale' => ''])->assertOk();

        $this->assertDatabaseHas('example_translations', ['example_id' => $example->id, 'locale' => 'it', 'seo_title' => null]);
        $this->assertDatabaseHas('example_translations', ['example_id' => $example->id, 'locale' => 'en', 'seo_title' => 'English SEO']);
    }

    #[Test]
    public function the_suffixed_name_of_a_translated_field_writes_its_own_locale_only(): void
    {
        $this->signInAs('su');
        $example = $this->translatedExample();

        $this->patchJson($this->url('examples', $example->id), ['field' => 'seo_title_en', 'value' => '', 'locale' => 'en'])->assertOk();

        $this->assertDatabaseHas('example_translations', ['example_id' => $example->id, 'locale' => 'en', 'seo_title' => null]);
        $this->assertDatabaseHas('example_translations', ['example_id' => $example->id, 'locale' => 'it', 'seo_title' => 'SEO italiano']);
    }

    #[Test]
    public function a_key_the_form_does_not_render_is_unprocessable(): void
    {
        $this->signInAs('su');
        $example = $this->translatedExample();

        $this->patchJson($this->url('examples', $example->id), ['field' => 'seo_title_it', 'value' => '', 'locale' => 'it'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field');

        $this->assertDatabaseHas('example_translations', ['example_id' => $example->id, 'locale' => 'it', 'seo_title' => 'SEO italiano']);
    }

    #[Test]
    public function the_paid_switch_writes_the_payment_through_its_order(): void
    {
        $this->signInAs('admin');
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->for(Country::factory())->create();
        $order = Order::factory()->for($user)->create([
            'cart_id' => Cart::factory()->for($user)->create()->id,
            'billing_address_id' => $address->id,
            'shipping_address_id' => $address->id,
        ]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'is_paid' => false]);

        $this->patchJson($this->url('orders', $order->id), ['field' => 'is_paid', 'value' => '1'])->assertOk();

        $this->assertTrue((bool) $payment->fresh()->is_paid);
    }

    #[Test]
    public function the_discount_list_writes_a_setting_through_the_settings_section(): void
    {
        $this->signInAs('admin');
        $setting = Setting::factory()->create(['value' => '10']);

        $this->patchJson($this->url('settings', $setting->id), ['field' => 'value', 'value' => '15'])->assertOk();

        $this->assertSame('15', $setting->fresh()->value);
    }

    #[Test]
    public function an_unknown_section_or_record_is_not_found(): void
    {
        $this->signInAs('su');

        $this->patchJson($this->url(Str::random(8), 1), ['field' => 'is_active', 'value' => '1'])->assertNotFound();
        $this->patchJson($this->url('articles', 999999), ['field' => 'is_active', 'value' => '1'])->assertNotFound();
    }

    #[Test]
    public function the_model_keyed_path_is_gone(): void
    {
        $this->signInAs('su');
        $article = Article::factory()->create(['is_active' => 0]);

        $this->patchJson(url("admin-era/api/update/updateItemField/Article/{$article->id}"), ['field' => 'is_active', 'value' => '1'])
            ->assertClientError();

        $this->assertSame(0, (int) $article->fresh()->is_active);
    }

    private function signInAs(string $role): void
    {
        $this->actingAs($this->adminUserWithRole($role), 'admin');
    }

    private function adminUserWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $adminUser->roles()->attach(Role::query()->firstOrCreate(['name' => $role], Role::factory()->make(['name' => $role, 'level' => 10])->getAttributes()));

        return $adminUser;
    }

    private function translatedExample(): Example
    {
        return Example::factory()->create([
            'en' => ['title' => 'Title', 'seo_title' => 'English SEO'],
            'it' => ['title' => 'Titolo', 'seo_title' => 'SEO italiano'],
        ]);
    }

    private function url(string $section, int|string $id): string
    {
        return route('admin.api.list_field', ['section' => $section, 'id' => $id]);
    }
}
